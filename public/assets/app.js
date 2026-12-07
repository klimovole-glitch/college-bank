/**
 * Колледж.Банк — клиентское поведение интерфейса.
 * Серверная проверка остаётся главной: скрипт только подсказывает и убирает случайные ошибки.
 */
(function () {
  'use strict';

  // 1. Счётчик символов у полей с maxlength (описание, сообщение, bio, навыки).
  document.querySelectorAll('textarea[maxlength], input[type="text"][maxlength]').forEach(function (field) {
    var max = parseInt(field.getAttribute('maxlength'), 10);
    if (!max) {
      return;
    }
    var counter = document.createElement('small');
    counter.className = 'counter';
    field.insertAdjacentElement('afterend', counter);

    function update() {
      var len = field.value.length;
      counter.textContent = len + ' / ' + max;
      counter.classList.toggle('warn', len >= max * 0.9);
    }
    field.addEventListener('input', update);
    update();
  });

  // 2. Подтверждение опасных действий: <form data-confirm="Текст вопроса">.
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  // 3. Защита от двойной отправки обычных форм (class="form").
  //    Кнопка блокируется после запуска отправки, чтобы не потерять name/value нажатой кнопки.
  document.querySelectorAll('form.form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (event.defaultPrevented) {
        return;
      }
      var buttons = form.querySelectorAll('button');
      window.setTimeout(function () {
        buttons.forEach(function (b) { b.disabled = true; });
      }, 0);
    });
  });

  // Возврат на страницу кнопкой «Назад»: снова включить кнопки.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      document.querySelectorAll('form.form button').forEach(function (b) { b.disabled = false; });
    }
  });
})();
