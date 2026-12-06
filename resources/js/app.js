import './bootstrap';
import 'bootstrap';

document.querySelectorAll('[data-otp-countdown]').forEach((countdown) => {
    const form = countdown.closest('form');
    const resendButton = form?.querySelector('[data-otp-resend]');
    const resendAt = Number(countdown.dataset.until);

    if (!(resendButton instanceof HTMLButtonElement) || !Number.isFinite(resendAt)) {
        return;
    }

    const updateCountdown = () => {
        const secondsRemaining = Math.max(0, Math.ceil(resendAt - Date.now() / 1000));
        resendButton.disabled = secondsRemaining > 0;
        countdown.textContent = secondsRemaining > 0
            ? `Vous pourrez renvoyer le code dans ${secondsRemaining} s.`
            : 'Vous pouvez demander un nouveau code.';
    };

    updateCountdown();
    window.setInterval(updateCountdown, 1000);
});

document.querySelectorAll('[data-equipment-image]').forEach((image) => {
    if (!(image instanceof HTMLImageElement)) {
        return;
    }

    image.addEventListener('error', () => {
        const fallback = image.dataset.fallbackSrc;
        if (fallback && image.src !== new URL(fallback, document.baseURI).href) {
            image.src = fallback;
        }
    });
});

const equipmentImageInput = document.querySelector('[data-equipment-image-input]');
const equipmentImagePreview = document.querySelector('[data-equipment-image-preview]');

if (equipmentImageInput instanceof HTMLInputElement && equipmentImagePreview instanceof HTMLImageElement) {
    let previewUrl = null;

    equipmentImageInput.addEventListener('change', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        const image = equipmentImageInput.files?.[0];
        if (!image) {
            equipmentImagePreview.src = equipmentImagePreview.dataset.defaultSrc;
            return;
        }

        previewUrl = URL.createObjectURL(image);
        equipmentImagePreview.src = previewUrl;
    });

    equipmentImagePreview.addEventListener('load', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
    });
}

const solarBot = document.querySelector('[data-solarbot]');

if (solarBot instanceof HTMLElement) {
    const messages = solarBot.querySelector('[data-solarbot-messages]');
    const form = solarBot.querySelector('[data-solarbot-form]');
    const textarea = solarBot.querySelector('textarea[name="message"]');
    const status = solarBot.querySelector('[data-solarbot-status]');
    const sendButton = solarBot.querySelector('[data-solarbot-send]');
    const csrf = solarBot.dataset.csrf;

    const appendMessage = (role, text, recommendations = [], source = null) => {
        const article = document.createElement('article');
        article.className = `ss-solarbot-message ${role === 'user' ? 'ss-solarbot-user' : 'ss-solarbot-assistant'}`;

        const sender = document.createElement('span');
        sender.className = 'ss-solarbot-sender';
        sender.textContent = role === 'user' ? 'Vous' : 'SolarBot';

        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        article.append(sender, paragraph);

        if (role !== 'user' && ['gemini', 'laravel'].includes(source)) {
            const sourceBadge = document.createElement('span');
            sourceBadge.className = 'ss-solarbot-source';
            sourceBadge.textContent = source === 'gemini' ? 'Gemini AI' : 'Assistant Laravel';
            article.append(sourceBadge);
        }

        if (recommendations.length > 0) {
            const cards = document.createElement('div');
            cards.className = 'ss-solarbot-equipment-list';

            recommendations.forEach((equipment) => {
                const card = document.createElement('a');
                card.className = 'ss-solarbot-equipment-card';
                card.href = equipment.url;

                const image = document.createElement('img');
                image.className = 'ss-solarbot-equipment-image';
                image.alt = `Photo de ${equipment.name}`;
                image.loading = 'lazy';
                image.addEventListener('error', () => {
                    const fallback = equipment.image_fallback_url;
                    if (fallback && image.src !== new URL(fallback, document.baseURI).href) {
                        image.src = fallback;
                    }
                });
                image.src = equipment.image_url;
                card.append(image);

                const name = document.createElement('strong');
                name.textContent = equipment.name;
                card.append(name);

                const details = [
                    equipment.category,
                    equipment.brand,
                    equipment.power_watt ? `${equipment.power_watt} W` : null,
                    `${equipment.daily_price} €/jour`,
                    equipment.location,
                ].filter(Boolean);
                const detail = document.createElement('span');
                detail.textContent = details.join(' · ');
                card.append(detail);
                cards.append(card);
            });

            article.append(cards);
        }

        messages.append(article);
        messages.scrollTop = messages.scrollHeight;
    };

    const sendMessage = async (message) => {
        if (!message || sendButton.disabled) {
            return;
        }

        appendMessage('user', message);
        status.textContent = 'SolarBot prépare une réponse…';
        sendButton.disabled = true;

        try {
            const response = await fetch(solarBot.dataset.chatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ message }),
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || data.errors?.message?.[0] || 'La demande n’a pas pu être traitée.');
            }

            appendMessage('model', data.reply, data.recommendations || [], data.source);
            status.textContent = '';
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'SolarBot est momentanément indisponible.';
            status.classList.add('text-danger');
        } finally {
            sendButton.disabled = false;
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const message = textarea.value.trim();
        if (!message) {
            return;
        }
        textarea.value = '';
        sendMessage(message);
    });

    solarBot.querySelectorAll('[data-solarbot-prompt]').forEach((button) => {
        button.addEventListener('click', () => {
            textarea.value = button.dataset.solarbotPrompt;
            form.requestSubmit();
        });
    });

    solarBot.querySelector('[data-solarbot-clear]').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        try {
            const response = await fetch(solarBot.dataset.clearUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            if (!response.ok) {
                throw new Error('La conversation n’a pas pu être effacée.');
            }

            messages.replaceChildren();
            appendMessage('model', 'Bonjour ! Je peux vous aider à explorer les équipements, comprendre le fonctionnement de SolarShare ou estimer une puissance solaire.', [], 'laravel');
            status.textContent = 'Conversation effacée.';
            status.classList.remove('text-danger');
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'Erreur lors de l’effacement.';
            status.classList.add('text-danger');
        } finally {
            button.disabled = false;
        }
    });
}

document.querySelectorAll('[data-energy-calculator]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const result = form.parentElement.querySelector('[data-energy-result]');
        result.textContent = 'Calcul en cours…';

        try {
            const response = await fetch(form.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.dataset.csrf,
                },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'Vérifiez les valeurs saisies.');
            }

            result.replaceChildren();
            const heading = document.createElement('strong');
            heading.textContent = `Puissance estimée : ${data.result.estimated_kw} kW`;
            const details = document.createElement('p');
            details.textContent = `Consommation : ${data.result.daily_kwh} kWh/jour · Soleil : ${data.result.sun_hours} h/jour · Rendement : ${data.result.efficiency_percent} %.`;
            const explanation = document.createElement('p');
            explanation.className = 'small text-secondary mb-0';
            explanation.textContent = data.explanation;
            const sourceBadge = document.createElement('span');
            sourceBadge.className = 'ss-solarbot-source';
            sourceBadge.textContent = data.source === 'laravel' ? 'Assistant Laravel' : 'Source inconnue';
            result.append(heading, details, explanation, sourceBadge);
        } catch (error) {
            result.textContent = error instanceof Error ? error.message : 'Le calcul n’a pas pu être effectué.';
            result.classList.add('text-danger');
        }
    });
});

document.querySelectorAll('[data-description-generate]').forEach((button) => {
    button.addEventListener('click', async () => {
        const form = button.closest('form');
        const status = form.querySelector('[data-description-status]');
        const description = form.querySelector('#description');
        button.disabled = true;
        status.textContent = 'SolarBot prépare une proposition…';
        status.classList.remove('text-danger');

        try {
            const response = await fetch(button.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': button.dataset.csrf,
                },
                body: JSON.stringify({
                    name: form.querySelector('#name').value,
                    category: form.querySelector('#category').value,
                    brand: form.querySelector('#brand').value,
                    power_watt: form.querySelector('#power_watt').value,
                    characteristics: form.querySelector('[data-description-characteristics]').value,
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'Vérifiez les informations de l’équipement.');
            }

            description.value = data.suggestion;
            status.textContent = `Proposition insérée dans le champ description · ${data.source === 'gemini' ? 'Gemini AI' : 'Assistant Laravel'}. Relisez-la et enregistrez le formulaire pour la publier.`;
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'La suggestion n’a pas pu être générée.';
            status.classList.add('text-danger');
        } finally {
            button.disabled = false;
        }
    });
});
