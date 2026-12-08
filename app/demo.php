<?php
declare(strict_types=1);

function demo_products(): array {
    $rows = [
        'Atta / Flour'=>[
            ['Aashirvaad Shudh Chakki Atta','5 kg',285,'Whole wheat chakki atta for soft rotis','photo-1574323347407-f5e1ad6d020b'],
            ['Pillsbury Chakki Fresh Atta','5 kg',275,'Fresh whole wheat flour for daily cooking','photo-1574323347407-f5e1ad6d020b'],
            ['Fortune Chakki Fresh Atta','5 kg',260,'Stone-ground atta with natural fibre','photo-1574323347407-f5e1ad6d020b'],
            ['Organic Whole Wheat Atta','1 kg',110,'Organic wheat flour for healthier meals','photo-1574323347407-f5e1ad6d020b'],
            ['Rajdhani Besan','500 g',120,'Fine gram flour for snacks and cooking','photo-1596040033229-a9821ebd058d'],
        ],
        'Dal / Pulses'=>[
            ['Premium Toor Dal','1 kg',180,'Clean, sorted pigeon peas','photo-1585996748173-7953c3d1dfd5'],
            ['Organic Moong Dal','1 kg',210,'Split green gram for khichdi and dal','photo-1610832958506-aa56368176cf'],
            ['Chana Dal','1 kg',145,'Fresh split chickpeas','photo-1585996748173-7953c3d1dfd5'],
            ['Masoor Dal','1 kg',150,'Quick-cooking red lentils','photo-1610832958506-aa56368176cf'],
            ['Rajma Kashmiri','1 kg',195,'Premium kidney beans','photo-1585996748173-7953c3d1dfd5'],
        ],
        'Cold Drinks'=>[
            ['Coca-Cola','2 litre',95,'Classic carbonated cola','photo-1622483767028-3f66f32aef97'],
            ['Pepsi Cola','2 litre',90,'Refreshing carbonated cola','photo-1629203851122-3726ecdf080e'],
            ['Sprite Lemon Drink','1.25 litre',85,'Clear lemon-lime soft drink','photo-1598183157201-87a33ab0cd8b'],
            ['Mountain Dew','1 litre',80,'Citrus-flavoured carbonated drink','photo-1629203851122-3726ecdf080e'],
            ['Frooti Mango Drink','600 ml',55,'Ready-to-drink mango beverage','photo-1600271886742-f049cd451bba'],
        ],
        'Packaged Water'=>[
            ['Bisleri 1L','1 litre',20,'Packaged drinking water','photo-1602143407151-7111542de6e8'],
            ['Aquafina 2L','2 litre',40,'Purified drinking water','photo-1548839140-29a749e1cf4d'],
            ['Kinley 5L','5 litre',60,'Sealed home-use water jar','photo-1602143407151-7111542de6e8'],
            ['Himalayan Natural Water','1 litre',90,'Natural mineral water','photo-1548839140-29a749e1cf4d'],
            ['Water 6-Pack','6 x 500 ml',120,'Convenient multi-bottle water pack','photo-1602143407151-7111542de6e8'],
        ],
        'Kurkure'=>[
            ['Kurkure Masala Munch','82 g',20,'Crunchy masala flavoured corn snack','photo-1599490659213-e2b9527bd087'],
            ['Kurkure Solid Masti','75 g',20,'Classic crunchy savoury snack','photo-1599490659213-e2b9527bd087'],
            ['Kurkure Green Chilli Chatka','85 g',20,'Bold green chilli flavour','photo-1599490659213-e2b9527bd087'],
            ['Kurkure Hyderabadi Hungama','75 g',20,'Spicy tangy South-style flavour','photo-1599490659213-e2b9527bd087'],
            ['Kurkure Puffcorn','55 g',20,'Light melt-in-mouth puff snack','photo-1599490659213-e2b9527bd087'],
        ],
        'Chips'=>[
            ['Lay’s Classic Salted','52 g',20,'Thin salted potato chips','photo-1566478989037-eec170784d0b'],
            ['Lay’s Magic Masala','52 g',20,'Indian masala flavoured chips','photo-1566478989037-eec170784d0b'],
            ['Kurkure-style Corn Chips','80 g',25,'Crunchy corn snack chips','photo-1566478989037-eec170784d0b'],
            ['Bingo Salted Chips','52 g',20,'Crispy salted potato chips','photo-1566478989037-eec170784d0b'],
            ['Doritos Nacho Chips','60 g',30,'Nacho cheese flavoured chips','photo-1566478989037-eec170784d0b'],
        ],
        'Namkeen'=>[
            ['Haldiram Aloo Bhujia','400 g',99,'Crispy potato and gram flour namkeen','photo-1599490659213-e2b9527bd087'],
            ['Haldiram Khatta Meetha','400 g',110,'Sweet and tangy mixed namkeen','photo-1599490659213-e2b9527bd087'],
            ['Bikaneri Bhujia','400 g',125,'Traditional spicy gram flour bhujia','photo-1599490659213-e2b9527bd087'],
            ['Dal Moth Namkeen','400 g',105,'Crunchy lentil and spice mix','photo-1599490659213-e2b9527bd087'],
            ['Moong Dal Namkeen','250 g',85,'Light salted fried moong dal','photo-1599490659213-e2b9527bd087'],
        ],
        'Cooking Oils & Ghee'=>[
            ['Patanjali Mustard Oil','1 litre',198,'Aromatic mustard cooking oil','photo-1474979266404-7eaacbcd87c5'],
            ['Fortune Sunflower Oil','1 litre',175,'Light sunflower cooking oil','photo-1474979266404-7eaacbcd87c5'],
            ['Gowardhan Pure Ghee','1 litre',650,'Pure dairy ghee','photo-1589985270826-4b7bb135bc9d'],
            ['Groundnut Oil','1 litre',220,'Balanced groundnut cooking oil','photo-1474979266404-7eaacbcd87c5'],
            ['Saffola Gold Oil','1 litre',199,'Refined blended cooking oil','photo-1474979266404-7eaacbcd87c5'],
        ],
        'Spices & Masala'=>[
            ['Everest Turmeric Powder','200 g',68,'Bright turmeric spice','photo-1596040033229-a9821ebd058d'],
            ['MDH Red Chilli Powder','100 g',84,'Mild hot red chilli powder','photo-1596040033229-a9821ebd058d'],
            ['Catch Coriander Powder','200 g',62,'Fresh ground coriander','photo-1596040033229-a9821ebd058d'],
            ['Everest Garam Masala','100 g',92,'Balanced ground spice blend','photo-1596040033229-a9821ebd058d'],
            ['Organic Cumin Seeds','200 g',115,'Whole cumin seeds','photo-1596040033229-a9821ebd058d'],
        ],
        'Tea, Coffee & Beverages'=>[
            ['Assam Gold Tea','500 g',320,'Strong aromatic Assam tea','photo-1544145945-f90425340c7e'],
            ['Organic Green Tea','100 bags',260,'Light unsweetened green tea','photo-1544145945-f90425340c7e'],
            ['Nescafe Classic Coffee','100 g',255,'Instant coffee powder','photo-1447933601403-0c6688de566e'],
            ['Himalayan Honey','250 g',225,'Natural multi-floral honey','photo-1587049352846-4a222e784d38'],
            ['Real Orange Juice','1 litre',105,'Ready-to-drink orange juice','photo-1600271886742-f049cd451bba'],
        ],
        'Atta / Flour'=>[
            ['Suji / Rava','1 kg',85,'Fine semolina for upma and halwa','photo-1574323347407-f5e1ad6d020b'],
            ['Cornflour','500 g',70,'Fine maize flour for sauces and baking','photo-1574323347407-f5e1ad6d020b'],
        ],
        'Dal / Pulses'=>[
            ['Kabuli Chana','1 kg',175,'Large white chickpeas','photo-1515543904379-3d757afe72aa'],
            ['Urad Dal','1 kg',175,'Whole black gram for dals and batter','photo-1610832958506-aa56368176cf'],
        ],
        'Spices & Masala'=>[
            ['Kasuri Methi','50 g',55,'Dried fenugreek leaves','photo-1596040033229-a9821ebd058d'],
            ['Sabji Masala','100 g',85,'Mixed spice blend for vegetable dishes','photo-1596040033229-a9821ebd058d'],
        ],
        'Dairy & Daily Essentials'=>[
            ['Amul Fresh Paneer','200 g',95,'Fresh soft paneer','photo-1628088062854-d1870b4553da'],
            ['Amul Salted Butter','500 g',270,'Creamy salted butter','photo-1589985270826-4b7bb135bc9d'],
            ['Britannia Good Day','600 g',145,'Crunchy butter cookies','photo-1499636136210-6f4ee915583e'],
            ['Premium Almonds','500 g',550,'Whole crunchy almonds','photo-1508061253366-f7da158b6d46'],
            ['Natural Jaggery Cubes','500 g',135,'Traditional cane jaggery','photo-1587049352846-4a222e784d38'],
            ['Amul Taaza Toned Milk','1 litre',72,'Fresh toned milk for tea and coffee','photo-1550583724-b2692b85b150'],
            ['Mother Dairy Full Cream Milk','1 litre',78,'Full cream fresh milk','photo-1550583724-b2692b85b150'],
            ['Amul Cheese Slices','200 g',145,'Processed cheese slices','photo-1628088062854-d1870b4553da'],
            ['Britannia Milk Bikis','800 g',95,'Classic milk biscuits','photo-1499636136210-6f4ee915583e'],
            ['Parle-G Gold','800 g',95,'Popular everyday glucose biscuits','photo-1499636136210-6f4ee915583e'],
            ['Balaji Wafers Masala Masti','90 g',30,'Popular Indian potato chips','photo-1566478989037-eec170784d0b'],
            ['Too Yumm! Potato Chips','70 g',25,'Crunchy baked potato chips','photo-1566478989037-eec170784d0b'],
            ['Bikaji Bhujia','400 g',110,'Classic Bikaneri bhujia namkeen','photo-1599490659213-e2b9527bd087'],
            ['Haldiram Soan Papdi','250 g',110,'Traditional flaky Indian sweet','photo-1599490659213-e2b9527bd087'],
            ['Cadbury Dairy Milk','58 g',100,'Milk chocolate bar','photo-1548907040-4d42eba0b9e8'],
        ],
    ];
    $products=[];
    $id=1;
    foreach($rows as $category=>$items){
        foreach($items as [$name,$unit,$price,$description,$photo]){
            $imageName = rawurlencode($name);
            $products[]=[
                'id'=>$id++,'name'=>$name,'category'=>$category,'price'=>$price,'mrp'=>(int)ceil($price*1.30),
                'unit'=>$unit,'seller'=>'Alien Grocery','description'=>$description,
                'image'=>'/assets/images/product-fallback.svg',
                'stock'=>25+(($id*7)%75),'rating'=>4.3+(($id%7)*0.05),'reviews'=>60+(($id*19)%220),
            ];
        }
    }
    return $products;
}
