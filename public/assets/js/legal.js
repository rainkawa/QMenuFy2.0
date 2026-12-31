(() => {
    'use strict';

    const dataNode = document.getElementById('legal-translations');
    if (!dataNode) return;

    const data = JSON.parse(dataNode.textContent);
    const page = data.page;
    const storageKey = 'qmenufy_legal_language';
    const flags = { sq: '🇦🇱', en: '🇬🇧', tr: '🇹🇷', de: '🇩🇪' };
    const names = { sq: 'Shqip', en: 'English', tr: 'Türkçe', de: 'Deutsch' };
    const picker = document.getElementById('legal-language');
    const trigger = picker.querySelector('.legal-language-trigger');
    const menu = picker.querySelector('.legal-language-menu');

    const tagline = {
        sq: 'Menu digjitale, pa komplikime.',
        en: 'Digital menus, made simple.',
        tr: 'Dijital menüler, kolayca.',
        de: 'Digitale Speisekarten. Einfach gemacht.'
    };

    function render(language) {
        if (!data.content[language] || !data.labels[language]) language = 'sq';
        const copy = data.content[language][page];
        const labels = data.labels[language];

        document.documentElement.lang = language;
        document.querySelector('[data-legal-title]').textContent = copy.title;
        document.querySelector('[data-legal-intro]').textContent = copy.intro;
        document.querySelector('[data-legal-label="legal"]').textContent = labels.legal;
        document.querySelector('[data-legal-label="updated"]').textContent = labels.updated;
        document.querySelector('[data-legal-tagline]').textContent = tagline[language];

        const sections = document.querySelector('[data-legal-sections]');
        sections.replaceChildren();

        copy.sections.forEach(([heading, paragraph]) => {
            const section = document.createElement('section');
            const h2 = document.createElement('h2');
            const p = document.createElement('p');
            h2.textContent = heading;
            p.textContent = paragraph;
            section.append(h2, p);
            sections.append(section);
        });

        const contact = document.createElement('section');
        const contactTitle = document.createElement('h2');
        contactTitle.textContent = '11. ' + labels.contact;
        const email = document.createElement('p');
        email.append(document.createTextNode(labels.email + ': '));
        const emailLink = document.createElement('a');
        emailLink.href = 'mailto:info@qmenufy.com';
        emailLink.textContent = 'info@qmenufy.com';
        email.append(emailLink);

        const whatsapp = document.createElement('p');
        whatsapp.append(document.createTextNode(labels.whatsapp + ': '));
        const whatsappLink = document.createElement('a');
        whatsappLink.href = 'https://wa.me/38349317381';
        whatsappLink.target = '_blank';
        whatsappLink.rel = 'noopener noreferrer';
        whatsappLink.textContent = '+383 49 317 381';
        whatsapp.append(whatsappLink);
        contact.append(contactTitle, email, whatsapp);
        sections.append(contact);

        document.querySelectorAll('[data-legal-label]').forEach(element => {
            const key = element.dataset.legalLabel;
            if (labels[key]) element.textContent = labels[key];
        });
        document.querySelectorAll('[data-legal-link]').forEach(element => {
            const key = element.dataset.legalLink;
            if (labels[key]) element.textContent = labels[key];
        });

        document.querySelector('.legal-current-flag').textContent = flags[language];
        trigger.setAttribute('aria-label', 'Language: ' + names[language]);
        menu.querySelectorAll('button').forEach(button => {
            button.classList.toggle('active', button.dataset.language === language);
        });

        document.title = copy.title + ' - QMenuFy';
        try { localStorage.setItem(storageKey, language); } catch (_) {}
    }

    trigger.addEventListener('click', () => {
        const open = picker.classList.toggle('open');
        trigger.setAttribute('aria-expanded', String(open));
    });

    menu.addEventListener('click', event => {
        const button = event.target.closest('button[data-language]');
        if (!button) return;
        render(button.dataset.language);
        picker.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('click', event => {
        if (!picker.contains(event.target)) {
            picker.classList.remove('open');
            trigger.setAttribute('aria-expanded', 'false');
        }
    });

    let initialLanguage = 'sq';
    try {
        const stored = localStorage.getItem(storageKey);
        if (stored && data.content[stored]) initialLanguage = stored;
    } catch (_) {}
    render(initialLanguage);
})();
