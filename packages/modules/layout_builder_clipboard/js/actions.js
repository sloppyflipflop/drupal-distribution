(function (Drupal, drupalSettings, once) {
  'use strict';

  let busy = false;
  let timer;
  let ready = drupalSettings.layoutBuilderClipboard.ready;
  let channel;

  function showPaste() {
    ready = true;
    document
      .querySelectorAll('#layout-builder .js-lbc-paste')
      .forEach((button) => {
        button.hidden = false;
      });
  }

  function notify(message) {
    const feedback = document.getElementById('lbc-feedback');
    clearTimeout(timer);
    feedback.textContent = message;
    Drupal.announce(message);
    timer = setTimeout(() => {
      feedback.textContent = '';
    }, 4500);
  }

  Drupal.AjaxCommands.prototype.lbcFeedback = function (ajax, response) {
    if (response.copied) {
      showPaste();
      channel?.postMessage('copied');
    }
    notify(response.message);
  };

  async function run(url) {
    const endpoint =
      /\/layout_builder\/clipboard\/(?:copy\/overrides\/[^/]+\/\d+\/[^/]+\/[a-f0-9-]+\/quick|paste\/overrides\/[^/]+\/\d+\/[^/]+)$/i;
    if (
      busy ||
      url.origin !== window.location.origin ||
      !endpoint.test(url.pathname)
    ) {
      return;
    }
    busy = true;
    try {
      const ajax = Drupal.ajax({
        url: url.href,
        progress: false,
        httpMethod: 'POST',
      });
      ajax.options.headers = {
        'X-CSRF-Token': drupalSettings.layoutBuilderClipboard.token,
      };
      await ajax.execute();
    } catch (error) {
      notify(
        Drupal.t('Clipboard action failed. Reload the layout and try again.'),
      );
    } finally {
      busy = false;
    }
  }

  Drupal.behaviors.layoutBuilderClipboard = {
    attach() {
      if (ready) {
        showPaste();
      }
      once('lbc-actions', 'body').forEach((body) => {
        if ('BroadcastChannel' in window) {
          channel = new BroadcastChannel('layout-builder-clipboard');
          channel.onmessage = (event) => {
            if (event.data === 'copied') {
              showPaste();
            }
          };
        }
        const feedback = document.createElement('div');
        feedback.id = 'lbc-feedback';
        body.appendChild(feedback);
        body.addEventListener(
          'click',
          (event) => {
            const paste = event.target.closest(
              '#layout-builder button.js-lbc-paste',
            );
            if (paste) {
              event.preventDefault();
              run(new URL(paste.dataset.pasteUrl, window.location.href));
              return;
            }
            const link = event.target.closest('#layout-builder a.js-lbc-copy');
            if (
              !link ||
              event.ctrlKey ||
              event.metaKey ||
              event.shiftKey ||
              event.altKey
            ) {
              return;
            }
            event.preventDefault();
            const url = new URL(link.href);
            url.searchParams.delete('destination');
            url.pathname = url.pathname.replace(/\/$/, '') + '/quick';
            const toggle = link
              .closest('.contextual')
              ?.querySelector('button.trigger');
            if (toggle && toggle.getAttribute('aria-expanded') === 'true') {
              toggle.click();
              toggle.focus({ preventScroll: true });
            }
            run(url);
          },
          true,
        );
      });
    },
  };
})(Drupal, drupalSettings, once);
