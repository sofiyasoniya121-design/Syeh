if ('serviceWorker' in navigator && location.protocol !== 'file:') {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
  });
}

const categoryDisclosure = document.querySelector('.category-disclosure');
if (categoryDisclosure instanceof HTMLDetailsElement) {
  const mobileCategories = window.matchMedia('(max-width: 580px)');
  const syncCategoryDisclosure = (event) => {
    categoryDisclosure.open = !event.matches;
  };
  syncCategoryDisclosure(mobileCategories);
  mobileCategories.addEventListener('change', syncCategoryDisclosure);
}

const shopSkeleton = document.querySelector('[data-shop-skeleton]');
const shopLoadingStatus = document.querySelector('[data-shop-loading-status]');
const showShopLoading = () => {
  if (!(shopSkeleton instanceof HTMLElement)) return;
  shopSkeleton.hidden = false;
  if (shopLoadingStatus instanceof HTMLElement) shopLoadingStatus.hidden = false;
  document.querySelector('[data-shop-results]')?.setAttribute('hidden', '');
  document.querySelector('[data-shop-empty]')?.setAttribute('hidden', '');
};
document.querySelector('[data-shop-filter-form]')?.addEventListener('submit', showShopLoading);
document.querySelectorAll('[data-shop-loading-link]').forEach((link) => {
  link.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    showShopLoading();
  });
});

document.querySelectorAll('.panel-sidebar-drawer').forEach((drawer) => {
  const compactPanel = window.matchMedia('(max-width: 900px)');
  drawer.open = !compactPanel.matches;
  compactPanel.addEventListener('change', (event) => {
    drawer.open = !event.matches;
  });
  drawer.querySelectorAll('a[href^="#"], a[data-admin-nav-link], a[data-panel-nav-link]').forEach((link) => {
    link.addEventListener('click', () => {
      if (compactPanel.matches) drawer.open = false;
    });
  });
});

document.querySelectorAll('[data-banner-carousel]').forEach((carousel) => {
  const slides = Array.from(carousel.querySelectorAll('[data-banner-slide]'));
  const controls = carousel.querySelector('[data-banner-controls]');
  const dots = carousel.querySelector('[data-banner-dots]');
  const previous = carousel.querySelector('[data-banner-previous]');
  const next = carousel.querySelector('[data-banner-next]');
  const toggle = carousel.querySelector('[data-banner-toggle]');
  if (slides.length < 2 || !(controls instanceof HTMLElement) || !(dots instanceof HTMLElement)
    || !(previous instanceof HTMLButtonElement) || !(next instanceof HTMLButtonElement)
    || !(toggle instanceof HTMLButtonElement)) return;

  carousel.classList.add('is-carousel');
  controls.hidden = false;
  let activeIndex = 0;
  let timer = 0;
  let pausedByInteraction = false;
  let autoplayEnabled = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const dotButtons = slides.length <= 10 ? slides.map((slide, index) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.setAttribute('aria-label', `Show banner ${index + 1} of ${slides.length}`);
    dot.addEventListener('click', () => showSlide(index, true));
    dots.append(dot);
    return dot;
  }) : [];
  if (dotButtons.length === 0) {
    dots.textContent = `1 / ${slides.length}`;
    dots.setAttribute('aria-label', 'Current banner');
  }

  const updateToggle = () => {
    toggle.textContent = autoplayEnabled ? 'Pause' : 'Play';
    toggle.setAttribute('aria-label', autoplayEnabled ? 'Pause automatic banner rotation' : 'Start automatic banner rotation');
  };
  const clearTimer = () => {
    window.clearInterval(timer);
    timer = 0;
  };
  const startTimer = () => {
    clearTimer();
    if (autoplayEnabled && !pausedByInteraction && !document.hidden) {
      timer = window.setInterval(() => showSlide(activeIndex + 1, false), 5000);
    }
  };
  function showSlide(index, manual) {
    activeIndex = (index + slides.length) % slides.length;
    slides.forEach((slide, slideIndex) => {
      const active = slideIndex === activeIndex;
      slide.hidden = !active;
      slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      if (dotButtons[slideIndex]) {
        dotButtons[slideIndex].setAttribute('aria-current', active ? 'true' : 'false');
      }
    });
    if (dotButtons.length === 0) dots.textContent = `${activeIndex + 1} / ${slides.length}`;
    carousel.setAttribute('aria-live', manual ? 'polite' : 'off');
    if (manual) startTimer();
  }

  previous.addEventListener('click', () => showSlide(activeIndex - 1, true));
  next.addEventListener('click', () => showSlide(activeIndex + 1, true));
  toggle.addEventListener('click', () => {
    autoplayEnabled = !autoplayEnabled;
    if (autoplayEnabled) pausedByInteraction = false;
    updateToggle();
    startTimer();
  });
  carousel.addEventListener('pointerenter', () => {
    pausedByInteraction = true;
    clearTimer();
  });
  carousel.addEventListener('pointerleave', () => {
    pausedByInteraction = false;
    startTimer();
  });
  carousel.addEventListener('focusin', () => {
    pausedByInteraction = true;
    clearTimer();
  });
  carousel.addEventListener('focusout', (event) => {
    if (!carousel.contains(event.relatedTarget)) {
      pausedByInteraction = false;
      startTimer();
    }
  });
  document.addEventListener('visibilitychange', startTimer);
  showSlide(0, false);
  updateToggle();
  startTimer();
});

document.querySelectorAll('.product-import-preview').forEach((form) => {
  const price = form.querySelector('[data-price-field]');
  const mrp = form.querySelector('[data-mrp-field]');
  const discount = form.querySelector('[data-discount-field]');
  if (!(price instanceof HTMLInputElement) || !(mrp instanceof HTMLInputElement)
    || !(discount instanceof HTMLInputElement)) return;

  const updateDiscount = () => {
    const priceValue = Number(price.value);
    const mrpValue = Number(mrp.value);
    if (priceValue > 0 && mrpValue > 0) {
      discount.value = Math.max(0, ((mrpValue - priceValue) / mrpValue) * 100).toFixed(2);
    }
  };
  price.addEventListener('input', updateDiscount);
  mrp.addEventListener('input', updateDiscount);
  discount.addEventListener('input', () => {
    const mrpValue = Number(mrp.value);
    const discountValue = Number(discount.value);
    if (mrpValue > 0 && discountValue >= 0 && discountValue <= 100) {
      price.value = (mrpValue * (1 - discountValue / 100)).toFixed(2);
    }
  });
});

document.querySelectorAll('form').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (event.defaultPrevented || form.target === '_blank') return;
    if (form.dataset.submitting === 'true') {
      event.preventDefault();
      return;
    }
    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
    const submitter = event.submitter instanceof HTMLButtonElement
      ? event.submitter
      : form.querySelector('button[type="submit"]');
    if (submitter instanceof HTMLButtonElement && submitter.type === 'submit') {
      submitter.classList.add('submitting');
      submitter.setAttribute('aria-busy', 'true');
    }
  });
});

const successMessages = Array.from(document.querySelectorAll('.form-success'));
if (successMessages.length > 0) {
  const toastRegion = document.createElement('div');
  toastRegion.className = 'toast-region';
  toastRegion.setAttribute('role', 'region');
  toastRegion.setAttribute('aria-label', 'Notifications');
  document.body.append(toastRegion);

  successMessages.forEach((message) => {
    message.setAttribute('role', 'status');
    message.classList.add('toast-notification');
    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.className = 'toast-dismiss';
    dismiss.textContent = 'Dismiss';
    dismiss.setAttribute('aria-label', 'Dismiss notification');
    dismiss.addEventListener('click', () => message.remove());
    message.append(dismiss);
    toastRegion.append(message);
  });
}

let activeBarcodeScanStop = null;

document.addEventListener('click', (event) => {
  if (!(event.target instanceof Element)) return;
  const cannedReplyButton = event.target.closest('[data-canned-reply]');
  if (cannedReplyButton instanceof HTMLButtonElement) {
    const replyForm = cannedReplyButton.closest('form');
    const replyField = replyForm instanceof HTMLFormElement
      ? replyForm.querySelector('textarea[name="message"]')
      : null;
    if (replyField instanceof HTMLTextAreaElement) {
      replyField.value = cannedReplyButton.dataset.cannedReply || '';
      replyField.dispatchEvent(new Event('input', { bubbles: true }));
      replyField.focus();
    }
    return;
  }
  const voiceSearchButton = event.target.closest('[data-voice-search]');
  if (voiceSearchButton instanceof HTMLButtonElement) {
    const voiceForm = voiceSearchButton.closest('form');
    const searchInput = voiceForm instanceof HTMLFormElement
      ? voiceForm.querySelector('input[name="q"]')
      : null;
    const languageInput = voiceForm instanceof HTMLFormElement
      ? voiceForm.querySelector('[data-voice-language]')
      : null;
    const status = voiceForm?.querySelector('[data-voice-status]');
    if (!(searchInput instanceof HTMLInputElement) || !(status instanceof HTMLElement)) return;

    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (typeof Recognition !== 'function') {
      status.textContent = 'Voice search is not supported in this browser. You can type or scan a barcode instead.';
      return;
    }

    const recognition = new Recognition();
    recognition.lang = languageInput instanceof HTMLSelectElement ? languageInput.value : 'en-IN';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;
    voiceSearchButton.disabled = true;
    status.textContent = 'Listening…';
    recognition.onresult = (resultEvent) => {
      const transcript = resultEvent.results?.[0]?.[0]?.transcript;
      if (typeof transcript === 'string' && transcript.trim() !== '') {
        searchInput.value = transcript.trim().slice(0, 120);
        status.textContent = 'Search text added. Review it, then apply filters.';
      } else {
        status.textContent = 'No speech was recognized. Try again or type your search.';
      }
    };
    recognition.onerror = (errorEvent) => {
      status.textContent = errorEvent.error === 'not-allowed'
        ? 'Microphone access was denied. You can type or scan a barcode instead.'
        : 'Voice search could not start. Try again or type your search.';
    };
    recognition.onend = () => {
      voiceSearchButton.disabled = false;
    };
    try {
      recognition.start();
    } catch {
      voiceSearchButton.disabled = false;
      status.textContent = 'Voice search could not start. Try again or type your search.';
    }
    return;
  }
  const stopBarcodeButton = event.target.closest('[data-stop-barcode-scan]');
  if (stopBarcodeButton instanceof HTMLButtonElement && activeBarcodeScanStop) {
    activeBarcodeScanStop('Camera scan stopped.');
    return;
  }
  const cameraSearchButton = event.target.closest('[data-camera-barcode-search]');
  if (cameraSearchButton instanceof HTMLButtonElement) {
    const cameraForm = cameraSearchButton.closest('form');
    const searchInput = cameraForm instanceof HTMLFormElement
      ? cameraForm.querySelector('input[name="q"]')
      : null;
    const video = cameraForm?.querySelector('[data-barcode-camera]');
    const status = cameraForm?.querySelector('[data-barcode-status]');
    const stopButton = cameraForm?.querySelector('[data-stop-barcode-scan]');
    if (!(searchInput instanceof HTMLInputElement)
      || !(video instanceof HTMLVideoElement)
      || !(status instanceof HTMLElement)
      || !(stopButton instanceof HTMLButtonElement)) return;

    const startScan = async () => {
      if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia || typeof window.BarcodeDetector !== 'function') {
        status.textContent = 'Camera barcode scanning is unavailable in this browser or connection. You can type or use a keyboard scanner.';
        return;
      }

      cameraSearchButton.disabled = true;
      status.textContent = 'Requesting camera permission…';
      let stream = null;
      let stopped = false;
      let frameId = 0;
      const cleanup = (message) => {
        if (stopped) return;
        stopped = true;
        cancelAnimationFrame(frameId);
        if (stream) stream.getTracks().forEach((track) => track.stop());
        video.srcObject = null;
        video.hidden = true;
        cameraSearchButton.disabled = false;
        stopButton.hidden = true;
        activeBarcodeScanStop = null;
        if (message) status.textContent = message;
      };

      activeBarcodeScanStop = cleanup;
      stopButton.hidden = false;
      try {
        const formats = await window.BarcodeDetector.getSupportedFormats();
        const supportedFormats = ['qr_code', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128']
          .filter((format) => formats.includes(format));
        if (supportedFormats.length === 0) {
          cleanup('This browser does not support a compatible barcode format.');
          return;
        }
        const detector = new window.BarcodeDetector({ formats: supportedFormats });
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: { ideal: 'environment' } },
          audio: false
        });
        video.srcObject = stream;
        video.hidden = false;
        await video.play();
        status.textContent = 'Point the camera at a barcode or QR code.';

        const scanFrame = async () => {
          if (stopped) return;
          if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
            try {
              const results = await detector.detect(video);
              const scannedValue = results[0]?.rawValue;
              if (typeof scannedValue === 'string' && scannedValue.trim() !== '') {
                searchInput.value = scannedValue.trim().slice(0, 120);
                cleanup('Scan added to search. Review it, then apply filters.');
                return;
              }
            } catch {
              cleanup('The camera scan failed. You can type or use a keyboard scanner.');
              return;
            }
          }
          frameId = requestAnimationFrame(() => { void scanFrame(); });
        };
        frameId = requestAnimationFrame(() => { void scanFrame(); });
      } catch {
        cleanup('Camera access or barcode detection failed. You can type or use a keyboard scanner.');
      }
    };

    void startScan();
    return;
  }
  const galleryButton = event.target.closest('[data-product-image]');
  if (galleryButton) {
    const mainImage = document.querySelector('#product-main-image');
    if (mainImage instanceof HTMLImageElement) {
      mainImage.src = galleryButton.dataset.productImage || '';
      const imageSrcset = galleryButton.dataset.productSrcset || '';
      if (imageSrcset) {
        mainImage.srcset = imageSrcset;
      } else {
        mainImage.removeAttribute('srcset');
      }
    }
    document.querySelectorAll('.product-gallery-thumbnail').forEach((thumbnail) => thumbnail.classList.remove('active'));
    galleryButton.classList.add('active');
    return;
  }
  const printButton = event.target.closest('[data-print-invoice]');
  if (printButton) {
    window.print();
    return;
  }
  const button = event.target.closest('button[data-confirm]');
  if (button && !window.confirm(button.dataset.confirm)) {
    event.preventDefault();
    event.stopPropagation();
  }
});

document.querySelectorAll('button').forEach((button) => {
  if (!button.closest('form') && !button.matches('[type="submit"]') && button.textContent.trim()) {
    button.style.cursor = 'pointer';
  }
});

document.querySelectorAll('img').forEach((image) => {
  image.addEventListener('error', () => {
    if (!image.dataset.fallback) {
      image.dataset.fallback = '1';
      const script = document.querySelector('script[src*="/assets/js/app.min.js"], script[src*="/assets/js/app.js"]');
      const base = script ? script.src.replace(/assets\/js\/app(?:\.min)?\.js(?:\?.*)?$/, '') : '/';
      image.src = base + 'assets/images/product-fallback.svg';
    }
  });
});

document.querySelectorAll('.master-catalog-picker').forEach((picker) => {
  const form = picker.closest('form');
  if (!form) return;

  const catalogFields = {
    name: form.querySelector('[name="name"]'),
    brand: form.querySelector('[name="brand"]'),
    category: form.querySelector('[name="category"]'),
    unit: form.querySelector('[name="unit"]'),
    mrp: form.querySelector('[name="mrp"]'),
    price: form.querySelector('[name="price"]'),
    description: form.querySelector('[name="description"]'),
    image: form.querySelector('[name="image"]'),
  };

  const setCatalogFieldsLocked = () => {
    const locked = picker.value !== '';
    ['name', 'brand', 'category', 'unit', 'mrp'].forEach((name) => {
      if (catalogFields[name] instanceof HTMLInputElement) {
        catalogFields[name].readOnly = locked;
      }
    });
  };

  picker.addEventListener('change', () => {
    const option = picker.selectedOptions[0];
    if (picker.value !== '') {
      const values = {
        name: option.dataset.name,
        brand: option.dataset.brand ?? '',
        category: option.dataset.category,
        unit: option.dataset.unit,
        mrp: option.dataset.mrp,
        price: option.dataset.price,
        description: option.dataset.description,
        image: option.dataset.imageUrl,
      };
      Object.entries(values).forEach(([name, value]) => {
        if (typeof value === 'string' && catalogFields[name] instanceof HTMLInputElement) {
          catalogFields[name].value = value;
        } else if (typeof value === 'string' && catalogFields[name] instanceof HTMLTextAreaElement) {
          catalogFields[name].value = value;
        }
      });
      if (catalogFields.category instanceof HTMLInputElement) {
        catalogFields.category.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
    setCatalogFieldsLocked();
  });
  setCatalogFieldsLocked();
});

const categoryTemplateScript = document.querySelector('#product-category-attribute-templates');
const categoryAttributeTemplates = categoryTemplateScript
  ? JSON.parse(categoryTemplateScript.textContent ?? '{}')
  : {};
document.querySelectorAll('[data-category-attribute-guidance]').forEach((guidance) => {
  const form = guidance.closest('form');
  const categoryField = form?.querySelector('[name="category"]');
  if (!(categoryField instanceof HTMLInputElement) || !(guidance instanceof HTMLElement)) return;

  const updateGuidance = () => {
    const category = categoryField.value.trim();
    const attributes = categoryAttributeTemplates[category];
    if (!Array.isArray(attributes) || attributes.length === 0) {
      guidance.hidden = true;
      guidance.textContent = '';
      return;
    }

    guidance.textContent = `${categoryTemplateScript?.dataset.heading ?? 'Suggested category fields (optional)'}: ${attributes.join(', ')}`;
    guidance.hidden = false;
  };
  categoryField.addEventListener('input', updateGuidance);
  categoryField.addEventListener('change', updateGuidance);
  updateGuidance();
});

document.querySelectorAll('[data-two-factor-qr]').forEach((container) => {
  const uri = container.dataset.otpauth;
  if (!uri || typeof window.qrcode !== 'function') {
    container.textContent = 'QR rendering is unavailable. Use the manual setup key below.';
    return;
  }

  try {
    const qr = window.qrcode(0, 'M');
    qr.addData(uri, 'Byte');
    qr.make();
    const image = document.createElement('img');
    image.alt = 'Authenticator setup QR code';
    image.width = 220;
    image.height = 220;
    image.src = qr.createDataURL(5, 20);
    container.replaceChildren(image);
  } catch {
    container.textContent = 'QR rendering failed. Use the manual setup key below.';
  }
});
