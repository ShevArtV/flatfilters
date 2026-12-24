export default class MainHandler {
  constructor(config) {
    if (window.FlatFilters && window.FlatFilters.MainHandler) return window.FlatFilters.MainHandler;
    const defaults = {
      sendEvent: 'si:send:finish',
      beforeSendEvent: 'si:send:before',
      formSelector: '[data-ff-form]',
      formKey: 'ffForm',
      resultSelector: '[data-ff-results]',
      resetBtnSelector: '[data-ff-reset]',
      filtersSelector: '[data-ff-filter]',
      selectedSelector: '[data-ff-selected]',
      totalSelector: '[data-ff-total]',
      timeSelector: '[data-ff-time]',
      tplSelector: '[data-ff-tpl]',
      itemSelector: '[data-ff-item="${key}-${value}"]',
      filterSelector: '[data-ff-filter="${key}"]',
      filterKey: 'ffFilter',
      captionKey: 'ffCaption',
      itemKey: 'ffItem',
      totalKey: 'ffTotal',
      hideClass: 'v_hidden',
    }
    this.events = {
      resetBefore: 'ff:before:reset',
      reset: 'ff:after:reset',
      remove: 'ff:before:remove',
      render: 'ff:before:render',
      disabling: 'ff:values:disabled'
    };
    this.config = Object.assign(defaults, config);
    this.form = document.querySelector(this.config.formSelector);
    this.resetBtn = document.querySelector(this.config.resetBtnSelector);
    this.presets = SendIt.getComponentCookie('presets', 'FlatFilters');
    this.selected = document.querySelector(this.config.selectedSelector);
    this.totalBlock = document.querySelector(this.config.totalSelector);
    this.timeBlock = document.querySelector(this.config.timeSelector);
    this.params = new URLSearchParams(window.location.search);
    this.captions = {};
    this.initialize();
  }

  initialize() {
    document.addEventListener(this.config.beforeSendEvent, (e) => {
      if (this.checkPreset(e.detail)) {
        this.beforeSendHandler(e)
      }
    })

    document.addEventListener(this.config.sendEvent, (e) => {
      if (this.checkPreset(e.detail)) {
        this.responseHandler(e.detail.result);
      }
    })

    document.addEventListener('change', async (e) => {
      if (e.target.closest(this.config.filtersSelector)) {
        await this.filter(e.target.closest(this.config.filtersSelector))
      }
    })

    document.addEventListener('submit', async (e) => {
      if (e.target.closest(this.config.formSelector)) {
        e.preventDefault();
        await this.submit(e);
      }
    })

    document.addEventListener('click', async (e) => {
      const valueItemSelector = this.config.itemSelector.replace('="${key}-${value}"', '');
      if (e.target.closest(this.config.resetBtnSelector)) {
        e.preventDefault();
        await this.reset()
      }
      if (e.target.closest(valueItemSelector)) {
        this.clearFilter(e.target.closest(valueItemSelector))
      }
    })

    document.addEventListener('ff:init', (e) => {
      this.sendResponse(this.presets.total);
      this.sendResponse(this.presets.disabling);
      if (window.location.search) {
        if (this.selected) {
          this.showSelectedValues();
        }
      }
      this.toggleVisabilityResetBtn();
    })
  }

  async filter(target) {
    this.changeValue(target);
    await this.sendResponse(this.presets.filtering);
  }

  async update() {
    const updElem = document.createElement('input');
    updElem.type = 'hidden';
    updElem.name = 'upd';
    updElem.value = '1';
    this.form.append(updElem);
    await this.sendResponse(this.presets.filtering);
  }

  async reset() {
    const filters = document.querySelectorAll(this.config.filtersSelector);

    document.dispatchEvent(new CustomEvent(this.events.resetBefore, {
      bubbles: true,
      cancelable: false,
      detail: {filters}
    }))


    filters.forEach(filter => {
      const type = this.getElemType(filter);
      switch (type) {
        case 'select':
        case 'multiple':
          const options = Array.from(filter.options);
          options.forEach(option => {
            option.selected = false
          });
          options[0].selected = true;
          break;
        case 'checkbox':
          filter.checked = false;
          break;
        case 'daterange':
          FlatFilters?.DatePicker?.reset(filter);
          break;
        case 'numrange':
          FlatFilters?.RangeSlider?.reset(filter.dataset[this.config.filterKey]);
          break;
        default:
          filter.value = '';
          break;
      }
    });
    this.params = new URLSearchParams();
    await this.update();
    this.resetBtn && this.resetBtn.classList.add(this.config.hideClass);

    document.dispatchEvent(new CustomEvent(this.events.reset, {
      bubbles: true,
      cancelable: false,
      detail: {filters}
    }))
  }

  async submit(e) {
    const form = e.target.closest(this.config.formSelector);
    const elements = Array.from(form.elements);
    elements.forEach(elem => this.changeValue(elem));
    await this.sendResponse(this.presets.filtering);
  }

  changeValue(elem) {
    if (elem.type === 'hidden') return true;
    const key = elem.dataset[this.config.filterKey] || elem.name;
    const type = this.getElemType(elem);
    if (!key) return true;
    this.setSearchParams(type, key, elem.value);
  }

  clearFilter(target) {
    const keyValue = this.splitItem(target.dataset[this.config.itemKey]);
    const filterSelector = this.getFilterSelector(keyValue[0]);
    let filter = this.form.querySelector(filterSelector) || document.querySelector(`[form="${this.form.id}"]${filterSelector}`);
    const type = this.getElemType(filter);
    switch (type) {
      case 'checkbox':
        filter = this.form.querySelector(`${filterSelector}[value="${CSS.escape(keyValue[1])}"]`)
          || document.querySelector(`[form="${this.form.id}"]${filterSelector}[value="${CSS.escape(keyValue[1])}"]`);
        filter.checked = false;
        break;
      case 'multiple':
        Array.from(filter.options).forEach(option => {
          if (option.value === keyValue[1]) option.selected = false;
        });
        break;
      case 'numrange':
        FlatFilters?.RangeSlider?.reset(keyValue[0]);
        break;
      default:
        filter.value = '';
        break;
    }

    const eventOptions = {target, filter, type};
    if (!document.dispatchEvent(new CustomEvent(this.events.remove, {
      bubbles: true,
      cancelable: true,
      detail: {eventOptions}
    }))) {
      return false;
    }

    target.remove();
    filter && filter.dispatchEvent(new Event('change', {bubbles: true}))
    !window.location.search && this.resetBtn && this.resetBtn.classList.add(this.config.hideClass);
  }

  renderValue(key, value, caption) {
    const tpl = document.querySelector(this.config.tplSelector)?.cloneNode(true);
    const item = document.querySelector(this.config.itemSelector.replace('${key}-${value}', () => CSS.escape(`${key}-${value}`)));
    if (!tpl || item) return;

    const eventOptions = {key, value, caption};
    if (!document.dispatchEvent(new CustomEvent(this.events.render, {
      bubbles: true,
      cancelable: true,
      detail: {eventOptions}
    }))) {
      return false;
    }

    tpl.innerHTML = tpl.innerHTML
      .replace(/\$(key|value|caption)/g, (match, name) => this.escapeHtml(eventOptions[name]));
    this.selected && this.selected.appendChild(tpl.content);
  }

  getFilterSelector(key) {
    return this.config.filterSelector.replace('${key}', () => CSS.escape(key));
  }

  escapeHtml(value) {
    const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;'};
    return String(value ?? '').replace(/[&<>"'`]/g, (char) => map[char]);
  }

  // Ключ фильтра дефиса не содержит, а значение может: делим по первому дефису.
  splitItem(item) {
    const position = item.indexOf('-');
    return position < 0 ? [item, ''] : [item.slice(0, position), item.slice(position + 1)];
  }

  resetSelectedValues() {
    const values = this.selected.querySelectorAll(this.config.itemSelector.replace('="${key}-${value}"', ''));
    values.length && values.forEach(el => el.remove())
    this.captions = [];
  }

  checkPreset(detail) {
    const presets = Object.values(this.presets);
    return presets.includes(detail.headers['X-SIPRESET'])
  }


  async sendResponse(preset) {
    if (!this.form) return;
    if (preset !== this.presets.disabling) {
      // Выборка изменилась — начинаем с первой страницы. Первая загрузка («total»)
      // выборку не меняет: номер из адреса остаётся.
      if (preset === this.presets.filtering) {
        this.resetPagination();
      }
      this.setHistory();
    }
    const params = new FormData(this.form);
    // Нетронутый слайдер не должен фильтровать: его границы динамически сужаются под
    // выборку, «ручки на краях» — показ доступного, а не выбор диапазона.
    this.stripUntouchedRanges(params);
    // Антибот SendIt не перезаписывает isBot, если он уже в параметрах. Без этого
    // быстрые клики по фильтрам без движения мыши ловят isBot=1 и «Если вы не робот».
    params.set('isBot', '0');
    const onsend = [];
    for (const [key, value] of params.entries()) {
      onsend.push(key);
    }
    SendIt.setComponentCookie('sitrusted', '1');
    this.form && await SendIt.Sending.prepareSendParams(this.form, preset, params);
  }

  resetPagination() {
    const pageInput = [...this.form.elements].find(
      (el) => el.matches && el.matches('[data-pn-current]')
    );
    if (pageInput) {
      pageInput.value = '1';
      this.params.delete(pageInput.name);
    }
  }

  stripUntouchedRanges(params) {
    document.querySelectorAll('[data-ff-range]').forEach((el) => {
      const key = el.dataset.ffRange;
      if (key && !el.dataset.ffTouched) {
        params.delete(`${key}[]`);
        params.delete(key);
      }
    });
  }

  setHistory() {
    const url = window.location.href;

    if (this.params && this.params.toString()) {
      window.history.replaceState({}, '', url.split('?')[0] + '?' + this.params.toString());
    } else {
      window.history.replaceState({}, '', url.split('?')[0]);
    }
  }

  beforeSendHandler(e) {
    e.detail.fetchOptions.headers['X-SIFORM'] = '';
    if (e.detail.target.closest(this.config.formSelector)) {
      e.detail.fetchOptions.headers['X-SIFORM'] = e.detail.target.closest(this.config.formSelector).dataset[this.config.formKey];
    }

    for (const [key, value] of e.detail.fetchOptions.body.entries()) {
      const filterSelector = this.getFilterSelector(key.replace('[]', ''));
      if (document.querySelector(filterSelector) && !this.params.has(key.replace('[]', ''))) {
        e.detail.fetchOptions.body.delete(key);
      }
    }

  }

  responseHandler(result) {
    //console.log(result);
    if (!result.data) return;
    const filters = document.querySelectorAll(this.config.filtersSelector);
    const updElem = this.form.querySelector('input[name="upd"][type="hidden"]');
    updElem && updElem.remove();

    this.toggleVisabilityResetBtn();
    if (!result.data.getDisabled) {
      result.data.filterValues && this.setDisabled(filters, result.data);
    } else {
      this.sendResponse(this.presets.disabling);
    }
    if (result.data.formName !== 'ff_disabling') {
      if (this.selected) {
        this.resetSelectedValues();
        this.showSelectedValues();
      }

      this.timeBlock && result.data.totalTime && (this.timeBlock.textContent = result.data.totalTime);
      const totalCount = this.totalBlock ? result.data[this.totalBlock.dataset[this.config.totalKey]] : 0;
      this.totalBlock && (this.totalBlock.textContent = totalCount);
    }

  }

  toggleVisabilityResetBtn() {
    if (!this.resetBtn) return;
    // Кнопка «Сбросить фильтры» реагирует только на фильтры: сортировка и номер
    // страницы — служебные параметры, выборку они не сужают.
    const hasFilters = [...new URLSearchParams(window.location.search).keys()]
      .some((key) => key !== 'sortby' && !key.endsWith('page'));
    this.resetBtn.classList[hasFilters ? 'remove' : 'add'](this.config.hideClass);
  }

  setDisabled(filters, data) {
    filters.forEach(el => {
      const key = el.dataset[this.config.filterKey];
      if (data.filterValues && data.filterValues[key]) {
        const type = this.getElemType(el);
        // DOM-значения строковые, даже если числовая колонка пришла из JSON числом.
        const values = (data.filterValues[key]['values'] || []).map(String);
        switch (type) {
          // getElemType возвращает 'multiple' для <select multiple>, поэтому оба
          // случая обрабатываем вместе — иначе опции мультиселекта не дизейблятся.
          case 'select':
          case 'multiple':
            if (!values) break;
            for (let i = 1; i < el.options.length; i++) {
              el.options[i].disabled = !values.includes(el.options[i].value);
            }
            break;
          case 'radio':
            if (!values) break;
            el.disabled = !values.includes(el.value);
            break;
          case 'checkbox':
            if (!values) break;
            const selector = this.getFilterSelector(key);
            const checkboxes = document.querySelectorAll(selector);
            checkboxes.forEach(el => {
              el.disabled = !values.includes(el.value);
            })
            /* if (document.querySelectorAll(selector).length === 1) {
                 el.disabled = !values.includes(el.value);
             }*/
            break;
        }

        document.dispatchEvent(new CustomEvent(this.events.disabling, {
          bubbles: true,
          cancelable: false,
          detail: {
            type: type,
            element: el,
            key: key,
            data: data,
            filters: filters
          }
        }))
      }
    });
  }

  showSelectedValues() {
    const urlParams = new URLSearchParams(window.location.search);
    for (const param of urlParams) {
      if (param[0] === 'sortby') continue;
      const selector = this.getFilterSelector(param[0]);
      const filter = this.form.querySelector(selector) || document.querySelector(`[form="${this.form.id}"]${selector}`);
      if (!filter) continue;
      const type = this.getElemType(filter);
      let values = []
      switch (type) {
        case 'checkbox':
          values = this.getCheckboxValue(param[0]);
          break;
        case 'multiple':
          values = this.getMultipleValues(param[0]);
          break;
        case 'select':
          this.captions[param[0]] = [{value: filter.value, caption: filter.options[filter.selectedIndex].dataset[this.config.captionKey] || filter.value}]
          break;
        case 'numrange':
          values = this.getNumrangeValues(param[0]);
          break;
        default:
          this.captions[param[0]] = [{value: filter.value, caption: filter.dataset[this.config.captionKey] || filter.value}]
          break;
      }
    }
    if (this.captions) {
      for (let key in this.captions) {
        this.captions[key].forEach(data => {
          this.renderValue(key, data.value, data.caption);
        })
      }
    }
  }

  setSearchParams(type, key, value = '') {
    if (['limit'].includes(key)) return;

    switch (type) {
      case 'checkbox':
      case 'multiple':
        this.addMultipleParam(key, type);
        break;
      case 'numrange':
        this.addNumrangeParam(key);
        break;
      default:
        this.addTextParam(key, value);
        break;
    }
  }

  addTextParam(key, value) {
    if (value) {
      this.params.set(key, value);
    } else {
      this.params.delete(key);
    }
  }

  addNumrangeParam(key) {
    this.params.delete(key);
    const values = this.getNumrangeValues(key);
    if (values.start !== values.min || values.end !== values.max) {
      this.params.set(key, `${values.start},${values.end}`);
    }
  }

  getNumrangeValues(key) {
    const {min, max, startField, endField} = FlatFilters?.RangeSlider?.getItems(key);
    this.captions[key] = [
      {value: startField.value + ',' + endField.value, caption: startField.value + ' - ' + endField.value},
    ]
    return {
      start: Number(startField.value),
      end: Number(endField.value),
      min: min,
      max: max
    };
  }

  addMultipleParam(key, type) {
    this.params.delete(key);
    const values = type === 'multiple' ? this.getMultipleValues(key) : this.getCheckboxValue(key);
    if (values.length) {
      this.params.set(key, values.map(value => value.replaceAll(',', '\\,')).join(','));
    }
  }

  getMultipleValues(key) {
    const values = [];
    this.captions[key] = [];
    const elem = document.querySelector(this.getFilterSelector(key));
    Array.from(elem.options).forEach(el => {
      if (el.selected && el.value) {
        values.push(el.value);
        this.captions[key].push({value: [el.value], caption: el.dataset[this.config.captionKey] || el.value});
      }
    });
    return values;
  }

  getCheckboxValue(key) {
    const checkboxes = document.querySelectorAll(this.getFilterSelector(key) + ':checked');
    const values = [];
    this.captions[key] = [];
    if (checkboxes.length) {
      checkboxes.forEach(el => {
        values.push(el.value);
        this.captions[key].push({value: [el.value], caption: el.dataset[this.config.captionKey] || el.value});
      });
    }
    return values;
  }

  getElemType(elem) {
    switch (elem.tagName.toLowerCase()) {
      case 'input':
        const startFieldSelector = FlatFilters?.RangeSlider?.config.startFieldSelector.replace('="${key}"', '');
        const endFieldSelector = FlatFilters?.RangeSlider?.config.endFieldSelector.replace('="${key}"', '');
        if (elem.closest(startFieldSelector) || elem.closest(endFieldSelector)) {
          return 'numrange';
        }

        const pickerSelector = FlatFilters?.DatePicker?.config.pickerSelector;
        if (elem.closest(pickerSelector)) {
          return 'daterange';
        }
        break;
      case 'select':
        return elem.multiple ? 'multiple' : 'select';

    }
    return elem.type;
  }
}
