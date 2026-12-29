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

document.addEventListener('click', (event) => {
  if (!(event.target instanceof Element)) return;
  const galleryButton = event.target.closest('[data-product-image]');
  if (galleryButton) {
    const mainImage = document.querySelector('#product-main-image');
    if (mainImage instanceof HTMLImageElement) {
      mainImage.src = galleryButton.dataset.productImage || '';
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
      const script = document.querySelector('script[src*="/assets/js/app.js"]');
      const base = script ? script.src.replace(/assets\/js\/app\.js(?:\?.*)?$/, '') : '/';
      image.src = base + 'assets/images/product-fallback.svg';
    }
  });
});

document.querySelectorAll('.master-catalog-picker').forEach((picker) => {
  const form = picker.closest('form');
  if (!form) return;

  const catalogFields = {
    name: form.querySelector('[name="name"]'),
    category: form.querySelector('[name="category"]'),
    unit: form.querySelector('[name="unit"]'),
    mrp: form.querySelector('[name="mrp"]'),
    price: form.querySelector('[name="price"]'),
    description: form.querySelector('[name="description"]'),
    image: form.querySelector('[name="image"]'),
  };

  const setCatalogFieldsLocked = () => {
    const locked = picker.value !== '';
    ['name', 'category', 'unit', 'mrp'].forEach((name) => {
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
    }
    setCatalogFieldsLocked();
  });

  setCatalogFieldsLocked();
});
