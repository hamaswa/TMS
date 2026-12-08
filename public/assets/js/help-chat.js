/**
 * Help chatbot: a scripted chat over the help questions the server allows this user.
 * No AI: topics and questions are buttons, and typed text is matched against
 * each question's wording and keywords (Urdu, English and Roman Urdu).
 */
(function () {
    'use strict';

    var root = document.getElementById('tms-help-chat');
    if (!root) return;

    var T = JSON.parse(root.querySelector('.tms-help-strings').textContent || '{}');
    var toggle = root.querySelector('.tms-help-toggle');
    var panel = root.querySelector('.tms-help-panel');
    var log = root.querySelector('.tms-help-log');
    var form = root.querySelector('.tms-help-form');
    var input = root.querySelector('.tms-help-input');
    var page = root.dataset.page || '';
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    var data = null;
    var loading = null;
    var byId = {};

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text != null) node.textContent = text;
        return node;
    }

    function scrollDown() {
        log.scrollTop = log.scrollHeight;
    }

    function say(who, text) {
        var bubble = el('div', 'tms-help-msg tms-help-msg--' + who);
        if (text != null) bubble.appendChild(el('div', null, text));
        if (who === 'bot' && root.dataset.avatar) {
            // Bot replies carry the agent's picture, like a chat app.
            var row = el('div', 'tms-help-row');
            var avatar = el('img');
            avatar.src = root.dataset.avatar;
            avatar.alt = '';
            row.appendChild(avatar);
            row.appendChild(bubble);
            log.appendChild(row);
        } else {
            log.appendChild(bubble);
        }
        scrollDown();
        return bubble;
    }

    function chips(bubble, items) {
        var wrap = el('div', 'tms-help-chips');
        items.forEach(function (item) {
            var chip = el('button', 'tms-help-chip');
            chip.type = 'button';
            if (item.icon) {
                var icon = el('i', 'fas ' + item.icon);
                icon.setAttribute('aria-hidden', 'true');
                chip.appendChild(icon);
            }
            chip.appendChild(document.createTextNode(item.label));
            chip.addEventListener('click', item.onClick);
            wrap.appendChild(chip);
        });
        bubble.appendChild(wrap);
        scrollDown();
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(body)
        }).catch(function () { /* Logging is best-effort. */ });
    }

    function load() {
        if (data) return Promise.resolve(data);
        if (loading) return loading;
        var url = root.dataset.articlesUrl + (page ? '?page=' + encodeURIComponent(page) : '');
        loading = fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (json) {
                data = json;
                byId = {};
                json.articles.forEach(function (article) { byId[article.id] = article; });
                return json;
            })
            .finally(function () { loading = null; });
        return loading;
    }

    function topicChips() {
        return data.topics.map(function (topic) {
            return { label: topic.name, icon: topic.icon, onClick: function () { openTopic(topic); } };
        });
    }

    function questionChips(ids) {
        return ids.filter(function (id) { return byId[id]; }).map(function (id) {
            return { label: byId[id].q, onClick: function () { openArticle(byId[id], true); } };
        });
    }

    function greet() {
        log.innerHTML = '';
        var bubble = say('bot', T.greeting);
        if (data.page_articles.length) {
            bubble.appendChild(el('strong', null, T.this_page));
            chips(bubble, questionChips(data.page_articles));
        }
        if (data.topics.length) {
            var heading = el('strong', null, T.topics);
            heading.style.marginTop = '8px';
            bubble.appendChild(heading);
            chips(bubble, topicChips());
        }
    }

    function start() {
        log.innerHTML = '';
        say('bot', T.loading);
        load().then(greet).catch(function () {
            log.innerHTML = '';
            var bubble = say('bot', T.error);
            chips(bubble, [{ label: T.retry, icon: 'fa-redo', onClick: start }]);
        });
    }

    function openTopic(topic) {
        say('user', topic.name);
        var bubble = say('bot', T.pick_question);
        chips(bubble, questionChips(topic.articles));
    }

    function supportLink(bubble) {
        if (!data.support_whatsapp) return;
        var link = el('a', 'tms-help-wa');
        link.href = 'https://wa.me/' + data.support_whatsapp;
        link.target = '_blank';
        link.rel = 'noopener';
        var icon = el('i', 'fab fa-whatsapp');
        icon.setAttribute('aria-hidden', 'true');
        link.appendChild(icon);
        link.appendChild(document.createTextNode(T.contact));
        bubble.appendChild(link);
        scrollDown();
    }

    function openArticle(article, echo) {
        if (echo) say('user', article.q);
        post(root.dataset.logUrl, { kind: 'open', article_id: article.id, page: page });

        var bubble = say('bot');
        bubble.appendChild(el('strong', null, article.q));
        var list = el('ol');
        article.steps.forEach(function (step) { list.appendChild(el('li', null, step)); });
        bubble.appendChild(list);

        if (article.url) {
            var go = el('a', 'tms-help-go');
            go.href = article.url;
            var icon = el('i', 'fas fa-external-link-alt');
            icon.setAttribute('aria-hidden', 'true');
            go.appendChild(icon);
            go.appendChild(document.createTextNode(T.go));
            bubble.appendChild(go);
        }

        var ask = el('div', null, T.helpful);
        ask.style.marginTop = '10px';
        bubble.appendChild(ask);
        chips(bubble, [
            { label: T.yes, icon: 'fa-thumbs-up', onClick: function () { vote(article, true, bubble); } },
            { label: T.no, icon: 'fa-thumbs-down', onClick: function () { vote(article, false, bubble); } }
        ]);

        var topic = data.topics.filter(function (t) { return t.id === article.topic; })[0];
        var others = topic ? topic.articles.filter(function (id) { return id !== article.id; }).slice(0, 4) : [];
        var next = say('bot', others.length ? T.more : null);
        chips(next, questionChips(others).concat([{ label: T.back_topics, icon: 'fa-th-large', onClick: showTopics }]));
    }

    function vote(article, helpful, bubble) {
        bubble.querySelectorAll('.tms-help-chips button').forEach(function (button) { button.disabled = true; });
        post(root.dataset.feedbackUrl, { article_id: article.id, helpful: helpful });
        var reply = say('bot', helpful ? T.thanks : T.sorry);
        if (!helpful) supportLink(reply);
    }

    function showTopics() {
        say('user', T.back_topics);
        var bubble = say('bot', T.topics);
        chips(bubble, topicChips());
    }

    // ---- Typed questions -------------------------------------------------

    function normalize(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/[ً-ٰٟ]/g, '')           // Urdu diacritics
            .replace(/[ي]/g, 'ی').replace(/[ك]/g, 'ک').replace(/ۀ/g, 'ہ')
            .replace(/[^\p{L}\p{N}]+/gu, ' ')
            .trim();
    }

    // Words too common to tell questions apart.
    var STOP = ' how do i to a the is of in my and can kaise kese kaisay karun karen karna kya hai ki ka ke ko me mein se main کیسے کریں کرنا کروں کیا ہے کی کا کے کو میں سے اور ایک ';

    function search(query) {
        var words = normalize(query).split(' ').filter(function (word) {
            return word.length > 1 && STOP.indexOf(' ' + word + ' ') === -1;
        });
        if (!words.length) return [];

        return data.articles.map(function (article) {
            var question = normalize(article.q);
            var all = normalize(article.words + ' ' + article.q);
            var matched = 0;
            var score = 0;
            words.forEach(function (word) {
                if (all.indexOf(word) !== -1) {
                    matched++;
                    score += question.indexOf(word) !== -1 ? 3 : 2;
                } else if (word.length > 3 && all.indexOf(word.slice(0, -1)) !== -1) {
                    // "suppliers" still finds "supplier".
                    matched++;
                    score += 1;
                }
            });
            return { article: article, score: score, matched: matched };
        }).filter(function (hit) {
            return hit.matched >= Math.ceil(words.length / 2);
        }).sort(function (a, b) {
            return b.score - a.score;
        }).slice(0, 5).map(function (hit) { return hit.article; });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var query = input.value.trim();
        if (!query || !data) return;
        input.value = '';
        say('user', query);

        var hits = search(query);
        post(root.dataset.logUrl, { kind: 'search', query: query, results_count: hits.length, page: page });

        if (hits.length === 1) {
            openArticle(hits[0], false);
        } else if (hits.length) {
            var bubble = say('bot', T.found);
            chips(bubble, hits.map(function (article) {
                return { label: article.q, onClick: function () { openArticle(article, true); } };
            }));
        } else {
            var miss = say('bot', T.not_found);
            supportLink(miss);
            chips(miss, topicChips());
        }
    });

    // ---- Open / close ----------------------------------------------------

    // The "Need help?" bubble only shows until the chat is first opened in this browser session.
    var SEEN_KEY = 'tms-help-seen';
    try { if (sessionStorage.getItem(SEEN_KEY)) root.classList.add('is-seen'); } catch (e) { /* storage blocked */ }

    function setOpen(open) {
        panel.hidden = !open;
        root.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            root.classList.add('is-seen');
            try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) { /* storage blocked */ }
            if (!log.childElementCount) start();
            setTimeout(function () { input.focus(); }, 50);
        } else {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', function () { setOpen(true); });
    root.querySelector('.tms-help-close').addEventListener('click', function () { setOpen(false); });
    root.querySelector('.tms-help-restart').addEventListener('click', function () {
        if (data) greet(); else start();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !panel.hidden) setOpen(false);
    });
})();
