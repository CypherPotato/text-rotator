<?php

declare(strict_types=1);

function html_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render_layout(array $config, string $title, string $body, array $options = []): string
{
    $stylesUrl = html_escape(app_url($config, 'assets/styles.css'));
    $scriptUrl = html_escape(app_url($config, 'assets/app.js'));
    $pageTitle = html_escape($title);
    $subtitle = $options['subtitle'] ?? 'Publish a pool of text pieces and expose them through a random plain-text URL.';
    $subtitleHtml = html_escape($subtitle);

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$pageTitle}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{$stylesUrl}">
    <script src="{$scriptUrl}" defer></script>
</head>
<body>
    <div class="page-shell">
        <header class="hero">
            <div class="hero__eyebrow">Plain text, random delivery</div>
            <h1 class="hero__title">Text Rotator</h1>
            <p class="hero__subtitle">{$subtitleHtml}</p>
        </header>
        {$body}
    </div>
</body>
</html>
HTML;
}

function render_editor_page(array $config, array $props): string
{
    $pageTitle = $props['page_title'] ?? 'Text Rotator';
    $formAction = html_escape((string) $props['form_action']);
    $submitLabel = html_escape((string) ($props['submit_label'] ?? 'Publish'));
    $items = $props['items'] ?? [''];
    $errors = $props['errors'] ?? [];
    $isEditing = (bool) ($props['is_editing'] ?? false);
    $publicUrl = isset($props['public_url']) ? html_escape((string) $props['public_url']) : null;
    $editUrl = isset($props['edit_url']) ? html_escape((string) $props['edit_url']) : null;
    $unpublishAction = isset($props['unpublish_action']) ? html_escape((string) $props['unpublish_action']) : null;

    $errorHtml = '';
    if ($errors !== []) {
        $messages = array_map(
            static fn(string $error): string => '<li>' . html_escape($error) . '</li>',
            $errors
        );
        $errorHtml = '<div class="alert alert--error"><strong>Fix this before continuing:</strong><ul>' . implode('', $messages) . '</ul></div>';
    }

    $cardsHtml = render_piece_cards($items);

    $utilityHtml = '';
    if ($isEditing && $publicUrl !== null && $editUrl !== null) {
        $utilityHtml = <<<HTML
        <section class="panel panel--links">
            <div>
                <p class="panel__kicker">Live links</p>
                <h2>Keep these handy</h2>
                <p>Your public URL returns one random text piece as <code>text/plain</code>. The edit URL is the secret key for this rotator.</p>
            </div>
            <div class="link-stack">
                <label class="field-label" for="public-url">Public URL</label>
                <div class="copy-row">
                    <input id="public-url" class="copy-input" type="text" value="{$publicUrl}" readonly>
                    <button class="ghost-button" type="button" data-copy-target="public-url">Copy</button>
                </div>
                <label class="field-label" for="edit-url">Edit URL</label>
                <div class="copy-row">
                    <input id="edit-url" class="copy-input" type="text" value="{$editUrl}" readonly>
                    <button class="ghost-button" type="button" data-copy-target="edit-url">Copy</button>
                </div>
            </div>
        </section>
HTML;
    }

    $dangerHtml = '';
    if ($isEditing && $unpublishAction !== null) {
        $dangerHtml = <<<HTML
        <section class="panel panel--danger">
            <div>
                <p class="panel__kicker">Unpublish</p>
                <h2>Retire this rotator</h2>
                <p>Removing it deletes all text pieces and disables both URLs immediately.</p>
            </div>
            <form method="post" action="{$unpublishAction}" onsubmit="return confirm('Unpublish this rotator and remove all pieces?');">
                <button class="danger-button" type="submit">Unpublish</button>
            </form>
        </section>
HTML;
    }

    $modeTitle = $isEditing ? 'Edit your published pieces' : 'Build your text pool';
    $modeText = $isEditing
        ? 'Change the list below and save. The public URL updates immediately.'
        : 'Add one or more text pieces. Publishing creates a public random-response URL and a secret edit URL.';
    $homeUrl = html_escape(app_url($config));

    $body = <<<HTML
<main class="main-grid">
    <section class="panel panel--editor">
        <div class="panel__header">
            <div>
                <p class="panel__kicker">Editor</p>
                <h2>{$modeTitle}</h2>
                <p>{$modeText}</p>
            </div>
            <a class="ghost-link" href="{$homeUrl}">Start a new rotator</a>
        </div>
        {$errorHtml}
        <form method="post" action="{$formAction}" class="editor-form" data-editor-form>
            <div class="piece-list" data-piece-list>
                {$cardsHtml}
            </div>
            <template data-piece-template>
                <article class="piece-card" data-piece-card>
                    <div class="piece-card__header">
                        <div>
                            <p class="piece-card__label">Text piece <span data-piece-number></span></p>
                            <p class="piece-card__hint">This is one possible plain-text response.</p>
                        </div>
                        <div class="piece-card__actions">
                            <button class="ghost-button" type="button" data-action="clone">Clone</button>
                            <button class="ghost-button" type="button" data-action="remove">Remove</button>
                        </div>
                    </div>
                    <label class="sr-only">Text piece</label>
                    <textarea name="items[]" rows="5" placeholder="Write a text piece here..."></textarea>
                </article>
            </template>
            <div class="editor-form__actions">
                <button class="ghost-button" type="button" data-add-piece>New piece</button>
                <button class="primary-button" type="submit">{$submitLabel}</button>
            </div>
        </form>
    </section>
    <aside class="sidebar">
        <section class="panel panel--notes">
            <p class="panel__kicker">How it works</p>
            <h2>Simple by design</h2>
            <ul class="feature-list">
                <li>Each published rotator gets a public query URL.</li>
                <li>That public URL returns a random saved piece as raw <code>text/plain</code>.</li>
                <li>The secret edit URL lets you change pieces or unpublish later.</li>
                <li>Rotators with no public access for more than 30 days are automatically deleted.</li>
            </ul>
        </section>
        {$utilityHtml}
        {$dangerHtml}
    </aside>
</main>
HTML;

    return render_layout($config, $pageTitle, $body);
}

function render_success_page(array $config, array $props): string
{
    $pageTitle = html_escape((string) ($props['page_title'] ?? 'Rotator ready'));
    $headline = html_escape((string) ($props['headline'] ?? 'Your text rotator is live'));
    $summary = html_escape((string) ($props['summary'] ?? 'Use the public URL anywhere you need a random text response.'));
    $publicUrl = html_escape((string) $props['public_url']);
    $editUrl = html_escape((string) $props['edit_url']);
    $homeUrl = html_escape(app_url($config));

    $body = <<<HTML
<main class="success-shell">
    <section class="panel panel--success">
        <p class="panel__kicker">Published</p>
        <h2>{$headline}</h2>
        <p>{$summary}</p>
        <div class="link-stack">
            <label class="field-label" for="success-public-url">Public URL</label>
            <div class="copy-row">
                <input id="success-public-url" class="copy-input" type="text" value="{$publicUrl}" readonly>
                <button class="ghost-button" type="button" data-copy-target="success-public-url">Copy</button>
            </div>
            <label class="field-label" for="success-edit-url">Edit URL</label>
            <div class="copy-row">
                <input id="success-edit-url" class="copy-input" type="text" value="{$editUrl}" readonly>
                <button class="ghost-button" type="button" data-copy-target="success-edit-url">Copy</button>
            </div>
        </div>
        <div class="cta-row">
            <a class="primary-link" href="{$editUrl}">Open edit page</a>
            <a class="ghost-link" href="{$publicUrl}">Open public URL</a>
            <a class="ghost-link" href="{$homeUrl}">Create another rotator</a>
        </div>
    </section>
    <section class="panel panel--notes compact-note">
        <p class="panel__kicker">Retention</p>
        <h2>Automatic cleanup</h2>
        <p>Any rotator without public access for more than 30 days is automatically deleted.</p>
    </section>
</main>
HTML;

    return render_layout($config, $pageTitle, $body, ['subtitle' => 'Your rotator is live. Keep the edit URL safe because it is the only way to make changes later.']);
}

function render_message_page(array $config, array $props): string
{
    $pageTitle = html_escape((string) ($props['page_title'] ?? 'Text Rotator'));
    $headline = html_escape((string) ($props['headline'] ?? 'Nothing here'));
    $message = html_escape((string) ($props['message'] ?? 'The requested resource is unavailable.'));
    $homeUrl = html_escape(app_url($config));
    $backLabel = html_escape((string) ($props['back_label'] ?? 'Back to editor'));

    $body = <<<HTML
<main class="success-shell">
    <section class="panel panel--success">
        <p class="panel__kicker">Status</p>
        <h2>{$headline}</h2>
        <p>{$message}</p>
        <div class="cta-row">
            <a class="primary-link" href="{$homeUrl}">{$backLabel}</a>
        </div>
    </section>
</main>
HTML;

    return render_layout($config, $pageTitle, $body);
}

function render_piece_cards(array $items): string
{
    $cards = [];

    foreach (array_values($items) as $index => $item) {
        $number = $index + 1;
        $value = html_escape((string) $item);
        $cards[] = <<<HTML
        <article class="piece-card" data-piece-card>
            <div class="piece-card__header">
                <div>
                    <p class="piece-card__label">Text piece <span data-piece-number>{$number}</span></p>
                    <p class="piece-card__hint">This is one possible plain-text response.</p>
                </div>
                <div class="piece-card__actions">
                    <button class="ghost-button" type="button" data-action="clone">Clone</button>
                    <button class="ghost-button" type="button" data-action="remove">Remove</button>
                </div>
            </div>
            <label class="sr-only">Text piece {$number}</label>
            <textarea name="items[]" rows="5" placeholder="Write a text piece here...">{$value}</textarea>
        </article>
HTML;
    }

    return implode('', $cards);
}
