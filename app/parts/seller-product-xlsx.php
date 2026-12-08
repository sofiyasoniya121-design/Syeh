<?php

function seller_product_xlsx_xml(string $contents, string $label): DOMDocument {
    if (stripos($contents, '<!DOCTYPE') !== false || stripos($contents, '<!ENTITY') !== false) {
        throw new InvalidArgumentException('The Excel workbook contains unsupported XML declarations.');
    }

    $previousErrorMode = libxml_use_internal_errors(true);
    try {
        $document = new DOMDocument();
        $document->resolveExternals = false;
        $document->substituteEntities = false;
        if (!$document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS)) {
            throw new InvalidArgumentException('The Excel workbook has invalid ' . $label . ' XML.');
        }
        return $document;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);
    }
}

function seller_product_xlsx_first_sheet_path(ZipArchive $zip): string {
    $workbookXml = $zip->getFromName('xl/workbook.xml');
    $relationshipsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($workbookXml === false || $relationshipsXml === false) {
        throw new InvalidArgumentException('The Excel workbook is missing its worksheet map.');
    }

    $workbook = seller_product_xlsx_xml($workbookXml, 'workbook');
    $workbookXPath = new DOMXPath($workbook);
    $sheet = $workbookXPath->query('//*[local-name()="sheets"]/*[local-name()="sheet"]')->item(0);
    if (!$sheet instanceof DOMElement) {
        throw new InvalidArgumentException('The Excel workbook has no worksheets.');
    }

    $relationshipId = $sheet->getAttributeNS(
        'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
        'id'
    );
    if ($relationshipId === '') {
        throw new InvalidArgumentException('The first worksheet reference is invalid.');
    }

    $relationships = seller_product_xlsx_xml($relationshipsXml, 'relationship');
    $relationshipsXPath = new DOMXPath($relationships);
    foreach ($relationshipsXPath->query('//*[local-name()="Relationship"]') as $relationship) {
        if (!$relationship instanceof DOMElement || $relationship->getAttribute('Id') !== $relationshipId) {
            continue;
        }
        if (strcasecmp($relationship->getAttribute('TargetMode'), 'External') === 0) {
            throw new InvalidArgumentException('External workbook worksheets are not supported.');
        }

        $target = str_replace('\\', '/', trim($relationship->getAttribute('Target')));
        if ($target === '' || preg_match('#(^|/)\.\.?(/|$)#', $target)) {
            throw new InvalidArgumentException('The first worksheet path is invalid.');
        }
        $path = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
        if (!str_starts_with($path, 'xl/worksheets/')) {
            throw new InvalidArgumentException('The first worksheet path is unsupported.');
        }
        return $path;
    }

    throw new InvalidArgumentException('The first worksheet could not be located.');
}

function seller_product_xlsx_shared_strings(ZipArchive $zip): array {
    $xml = $zip->getFromName('xl/sharedStrings.xml');
    if ($xml === false) {
        return [];
    }
    $document = seller_product_xlsx_xml($xml, 'shared strings');
    $xpath = new DOMXPath($document);
    $strings = [];
    foreach ($xpath->query('//*[local-name()="sst"]/*[local-name()="si"]') as $item) {
        $strings[] = $item->textContent;
        if (count($strings) > 50000) {
            throw new InvalidArgumentException('The Excel workbook contains too many shared strings.');
        }
    }
    return $strings;
}

function seller_product_xlsx_row_cells(DOMElement $row, array $sharedStrings): array {
    $namespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $cells = [];
    $formulas = [];
    foreach ($row->getElementsByTagNameNS($namespace, 'c') as $cell) {
        if (!$cell instanceof DOMElement || !preg_match('/^([A-Z]+)\d+$/i', $cell->getAttribute('r'), $match)) {
            throw new InvalidArgumentException('A worksheet cell has an invalid reference.');
        }

        $column = 0;
        foreach (str_split(strtoupper($match[1])) as $letter) {
            $column = ($column * 26) + ord($letter) - 64;
        }
        if ($column < 1 || $column > 64) {
            throw new InvalidArgumentException('The workbook contains an unsupported column.');
        }

        $formula = $cell->getElementsByTagNameNS($namespace, 'f')->length > 0;
        $type = $cell->getAttribute('t');
        $value = '';
        if ($type === 'inlineStr') {
            $inline = $cell->getElementsByTagNameNS($namespace, 'is')->item(0);
            $value = $inline?->textContent ?? '';
        } else {
            $valueNode = $cell->getElementsByTagNameNS($namespace, 'v')->item(0);
            if ($valueNode) {
                $value = $valueNode->textContent;
            }
            if ($type === 's' && $value !== '') {
                if (!ctype_digit($value) || !array_key_exists((int)$value, $sharedStrings)) {
                    throw new InvalidArgumentException('The workbook contains an invalid shared-string reference.');
                }
                $value = $sharedStrings[(int)$value];
            } elseif ($type === 'e') {
                throw new InvalidArgumentException('The workbook contains a spreadsheet error value.');
            }
        }

        $cells[$column] = trim((string)$value);
        if ($formula) {
            $formulas[$column] = true;
        }
    }

    return ['cells' => $cells, 'formulas' => $formulas];
}

function parse_seller_product_xlsx_upload(array $upload): array {
    $error = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The Excel file is too large.',
            UPLOAD_ERR_NO_FILE => 'Choose an .xlsx workbook to import.',
            default => 'The Excel file upload did not complete. Please try again.',
        };
        throw new InvalidArgumentException($message);
    }

    $fileName = (string)($upload['name'] ?? '');
    if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'xlsx') {
        throw new InvalidArgumentException('Upload an Excel workbook in .xlsx format.');
    }
    $temporaryPath = (string)($upload['tmp_name'] ?? '');
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('The uploaded Excel file could not be verified.');
    }
    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Excel workbooks must be between 1 byte and 5 MB.');
    }
    if (!class_exists(ZipArchive::class) || !class_exists(DOMDocument::class)) {
        throw new RuntimeException('Excel import is unavailable because the server is missing ZIP/XML support.');
    }

    $zip = new ZipArchive();
    if ($zip->open($temporaryPath) !== true) {
        throw new InvalidArgumentException('The uploaded file is not a readable .xlsx workbook.');
    }

    try {
        if ($zip->numFiles > 200) {
            throw new InvalidArgumentException('The Excel workbook contains too many embedded files.');
        }
        $expandedSize = 0;
        $entryNames = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if (!is_array($entry)) {
                throw new InvalidArgumentException('The Excel workbook archive is invalid.');
            }
            $entryName = (string)($entry['name'] ?? '');
            if ($entryName === '' || $entryName[0] === '/' || preg_match('#(^|/)\.\.?(/|$)#', $entryName)) {
                throw new InvalidArgumentException('The Excel workbook contains an invalid archive path.');
            }
            if (isset($entryNames[$entryName])) {
                throw new InvalidArgumentException('The Excel workbook contains duplicate archive entries.');
            }
            $entryNames[$entryName] = true;
            $entrySize = (int)($entry['size'] ?? 0);
            if ($entrySize < 0 || $entrySize > 10 * 1024 * 1024) {
                throw new InvalidArgumentException('An Excel workbook component is too large.');
            }
            $expandedSize += $entrySize;
            if ($expandedSize > 25 * 1024 * 1024) {
                throw new InvalidArgumentException('The expanded Excel workbook exceeds the 25 MB safety limit.');
            }
        }

        $sheetPath = seller_product_xlsx_first_sheet_path($zip);
        $sheetXml = $zip->getFromName($sheetPath);
        if ($sheetXml === false) {
            throw new InvalidArgumentException('The first Excel worksheet is missing.');
        }
        $worksheet = seller_product_xlsx_xml($sheetXml, 'worksheet');
        $worksheetXPath = new DOMXPath($worksheet);
        $worksheetRows = $worksheetXPath->query('//*[local-name()="sheetData"]/*[local-name()="row"]');
        if (!$worksheetRows || $worksheetRows->length < 2 || $worksheetRows->length > 251) {
            throw new InvalidArgumentException('The workbook must contain a header and no more than 250 product rows.');
        }

        $sharedStrings = seller_product_xlsx_shared_strings($zip);
        $firstRow = $worksheetRows->item(0);
        if (!$firstRow instanceof DOMElement) {
            throw new InvalidArgumentException('The Excel workbook header row is invalid.');
        }
        $headerData = seller_product_xlsx_row_cells($firstRow, $sharedStrings);
        $headerMap = [];
        foreach ($headerData['cells'] as $column => $header) {
            if (isset($headerData['formulas'][$column])) {
                throw new InvalidArgumentException('Excel header cells cannot contain formulas.');
            }
            $key = strtoupper(trim($header));
            if ($key !== '') {
                $headerMap[$key] = $column;
            }
        }

        $requiredHeaders = [
            'SKU',
            'CATEGORY',
            'PRODUCT_TITLE',
            'PACK_SIZE_WEIGHT',
            'MRP_INR',
            'SELLING_PRICE_INR',
            'STOCK_QTY',
            'KEEP_IN_STORE (YES/NO)',
        ];
        foreach ($requiredHeaders as $header) {
            if (!isset($headerMap[$header])) {
                throw new InvalidArgumentException('The workbook is missing the required "' . $header . '" column.');
            }
        }

        $optionalHeaders = [
            'BRAND',
            'DIMENSIONS_LXWXH',
            'QUALITY_GRADE',
            'SHORT_DESCRIPTION',
            'FULL_DESCRIPTION',
            'IMAGE_URL',
        ];
        $products = [];
        for ($rowIndex = 1; $rowIndex < $worksheetRows->length; $rowIndex++) {
            $row = $worksheetRows->item($rowIndex);
            if (!$row instanceof DOMElement) {
                continue;
            }
            $rowData = seller_product_xlsx_row_cells($row, $sharedStrings);
            $cells = $rowData['cells'];
            if (!array_filter($cells, static fn(string $value): bool => $value !== '')) {
                continue;
            }
            $rowNumber = (int)$row->getAttribute('r');
            if ($rowNumber < 2) {
                $rowNumber = $rowIndex + 1;
            }

            foreach ($requiredHeaders as $header) {
                $column = $headerMap[$header];
                if (isset($rowData['formulas'][$column])) {
                    throw new InvalidArgumentException('Excel row ' . $rowNumber . ' uses a formula in required column "' . $header . '". Save a value instead.');
                }
            }
            foreach ($optionalHeaders as $header) {
                if (isset($headerMap[$header]) && isset($rowData['formulas'][$headerMap[$header]])) {
                    throw new InvalidArgumentException('Excel row ' . $rowNumber . ' uses a formula in "' . $header . '". Save a value instead.');
                }
            }

            $product = ['row_number' => $rowNumber];
            foreach (array_merge($requiredHeaders, $optionalHeaders) as $header) {
                $product[strtolower($header)] = isset($headerMap[$header])
                    ? (string)($cells[$headerMap[$header]] ?? '')
                    : '';
            }
            $products[] = $product;
        }

        if (!$products) {
            throw new InvalidArgumentException('The Excel workbook contains no product rows.');
        }
        return $products;
    } finally {
        $zip->close();
    }
}

function prepare_seller_product_xlsx_rows(array $workbookRows): array {
    $products = [];
    $excluded = 0;
    $seenSkus = [];
    foreach ($workbookRows as $row) {
        $rowNumber = (int)$row['row_number'];
        $keepInStore = strtoupper(trim((string)$row['keep_in_store (yes/no)']));
        if ($keepInStore === 'NO') {
            $excluded++;
            continue;
        }
        if ($keepInStore !== 'YES') {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': Keep_In_Store must be YES or NO.');
        }

        $sku = trim((string)$row['sku']);
        $name = trim((string)$row['product_title']);
        $category = trim((string)$row['category']);
        $brand = trim((string)$row['brand']);
        $unit = trim((string)$row['pack_size_weight']);
        $mrp = filter_var(trim((string)$row['mrp_inr']), FILTER_VALIDATE_FLOAT);
        $price = filter_var(trim((string)$row['selling_price_inr']), FILTER_VALIDATE_FLOAT);
        $stockInput = trim((string)$row['stock_qty']);
        if ($sku === '' || strlen($sku) > 100 || !preg_match('/^[A-Za-z0-9._-]+$/', $sku)) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': SKU must contain 1-100 letters, numbers, dots, underscores, or hyphens.');
        }
        if (isset($seenSkus[strtolower($sku)])) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': duplicate SKU "' . $sku . '" in this workbook.');
        }
        $seenSkus[strtolower($sku)] = true;
        if ($name === '' || strlen($name) > 180 || $category === '' || strlen($category) > 80 || $unit === '' || strlen($unit) > 30 || strlen($brand) > 100) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': product name, category, pack size, or brand is invalid.');
        }
        if ($mrp === false || $price === false || !is_finite((float)$mrp) || !is_finite((float)$price) || $price <= 0 || $mrp < $price || $mrp > 99999999.99) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': MRP and selling price must be valid, and MRP cannot be lower than the selling price.');
        }
        if (!preg_match('/^\d+(?:\.0+)?$/', $stockInput)) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': stock must be a whole number.');
        }
        $stock = (int)$stockInput;
        if ($stock < 0 || $stock > 4294967295) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': stock is outside the supported range.');
        }

        $imageUrl = trim((string)$row['image_url']);
        $imageHost = strtolower((string)parse_url($imageUrl, PHP_URL_HOST));
        $imagePath = strtolower((string)parse_url($imageUrl, PHP_URL_PATH));
        $placeholderImage = $imageUrl === ''
            || (in_array($imageHost, ['alienterprise.co.in', 'alienterprises.co.in'], true) && basename($imagePath) === 'product-image.php');
        if ($placeholderImage) {
            $imageUrl = '';
        } else {
            validate_product_image_reference($imageUrl);
        }

        $descriptionParts = [];
        $shortDescription = trim((string)$row['short_description']);
        $fullDescription = trim((string)$row['full_description']);
        $dimensions = trim((string)$row['dimensions_lxwxh']);
        $qualityGrade = trim((string)$row['quality_grade']);
        $descriptionParts[] = 'SKU: ' . $sku;
        if ($shortDescription !== '') {
            $descriptionParts[] = $shortDescription;
        }
        if ($fullDescription !== '') {
            $descriptionParts[] = $fullDescription;
        }
        if ($dimensions !== '') {
            $descriptionParts[] = 'Dimensions: ' . $dimensions;
        }
        if ($qualityGrade !== '') {
            $descriptionParts[] = 'Quality grade: ' . $qualityGrade;
        }
        if ($placeholderImage) {
            $descriptionParts[] = 'Product photo pending; the storefront uses a generic illustration, not a photo of the actual pack.';
        }
        $description = implode(' ', $descriptionParts);
        if (strlen($description) > 65535) {
            throw new InvalidArgumentException('Excel row ' . $rowNumber . ': product description is too long.');
        }

        $products[] = [
            'row_number' => $rowNumber,
            'sku' => $sku,
            'name' => $name,
            'category' => $category,
            'brand' => $brand,
            'unit' => $unit,
            'price' => (float)$price,
            'mrp' => (float)$mrp,
            'stock' => $stock,
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'description' => $description,
        ];
    }

    if (!$products) {
        throw new InvalidArgumentException('No rows marked YES in Keep_In_Store are available to import.');
    }
    return ['products' => $products, 'excluded' => $excluded];
}
