<?php

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

$config = app_config();
$pdo = Database::connect($config);
$repository = new RotatorRepository($pdo);
$service = new RotatorService($repository, (int) $config['inactivity_days']);
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$path = request_path();

try {
    if ($method === 'GET' && $path === '/') {
        respond_html(render_editor_page($config, [
            'page_title' => 'Text Rotator',
            'form_action' => app_url($config, 'publish'),
            'submit_label' => 'Publish',
            'items' => [''],
        ]));
    }

    if ($method === 'POST' && $path === '/publish') {
        $items = parse_items_from_request();

        try {
            $published = $service->publish($items);

            respond_html(render_success_page($config, [
                'page_title' => 'Rotator ready',
                'headline' => 'Your rotator is live',
                'summary' => 'Use the public URL anywhere you need one random text answer.',
                'public_url' => app_url($config, 'r/' . $published['id']),
                'edit_url' => app_url($config, 'edit/' . $published['id'] . '/' . $published['edit_token']),
            ]));
        } catch (ValidationException $exception) {
            respond_html(render_editor_page($config, [
                'page_title' => 'Text Rotator',
                'form_action' => app_url($config, 'publish'),
                'submit_label' => 'Publish',
                'items' => $items === [] ? [''] : $items,
                'errors' => [$exception->getMessage()],
            ]), 422);
        }
    }

    if ($method === 'GET' && preg_match('#^/r/([a-f0-9]{10})$#', $path, $matches) === 1) {
        $text = $service->getRandomText($matches[1]);
        if ($text === null) {
            respond_text("Not found.\n", 404);
        }

        respond_text($text);
    }

    if ($method === 'GET' && preg_match('#^/edit/([a-f0-9]{10})/([a-f0-9]{32})$#', $path, $matches) === 1) {
        [$fullMatch, $id, $editToken] = $matches;
        $record = $service->getEditor($id, $editToken);
        if ($record === null) {
            respond_html(render_message_page($config, [
                'page_title' => 'Rotator unavailable',
                'headline' => 'This rotator is unavailable',
                'message' => 'It may have been unpublished or automatically deleted after 30 days without public access.',
                'back_label' => 'Create a new rotator',
            ]), 404);
        }

        respond_html(render_editor_page($config, [
            'page_title' => 'Edit rotator',
            'form_action' => app_url($config, 'edit/' . $id . '/' . $editToken),
            'submit_label' => 'Save changes',
            'items' => $record['items'],
            'is_editing' => true,
            'public_url' => app_url($config, 'r/' . $id),
            'edit_url' => app_url($config, 'edit/' . $id . '/' . $editToken),
            'unpublish_action' => app_url($config, 'edit/' . $id . '/' . $editToken . '/unpublish'),
        ]));
    }

    if ($method === 'POST' && preg_match('#^/edit/([a-f0-9]{10})/([a-f0-9]{32})$#', $path, $matches) === 1) {
        [$fullMatch, $id, $editToken] = $matches;
        $items = parse_items_from_request();

        try {
            $updated = $service->update($id, $editToken, $items);
            if ($updated === null) {
                respond_html(render_message_page($config, [
                    'page_title' => 'Rotator unavailable',
                    'headline' => 'This rotator is unavailable',
                    'message' => 'It may have been unpublished or automatically deleted after 30 days without public access.',
                    'back_label' => 'Create a new rotator',
                ]), 404);
            }

            respond_html(render_success_page($config, [
                'page_title' => 'Rotator updated',
                'headline' => 'Changes published instantly',
                'summary' => 'The public URL now rotates through the updated list of text pieces.',
                'public_url' => app_url($config, 'r/' . $id),
                'edit_url' => app_url($config, 'edit/' . $id . '/' . $editToken),
            ]));
        } catch (ValidationException $exception) {
            respond_html(render_editor_page($config, [
                'page_title' => 'Edit rotator',
                'form_action' => app_url($config, 'edit/' . $id . '/' . $editToken),
                'submit_label' => 'Save changes',
                'items' => $items === [] ? [''] : $items,
                'errors' => [$exception->getMessage()],
                'is_editing' => true,
                'public_url' => app_url($config, 'r/' . $id),
                'edit_url' => app_url($config, 'edit/' . $id . '/' . $editToken),
                'unpublish_action' => app_url($config, 'edit/' . $id . '/' . $editToken . '/unpublish'),
            ]), 422);
        }
    }

    if ($method === 'POST' && preg_match('#^/edit/([a-f0-9]{10})/([a-f0-9]{32})/unpublish$#', $path, $matches) === 1) {
        [$fullMatch, $id, $editToken] = $matches;
        $deleted = $service->unpublish($id, $editToken);
        if (!$deleted) {
            respond_html(render_message_page($config, [
                'page_title' => 'Rotator unavailable',
                'headline' => 'This rotator is unavailable',
                'message' => 'It may have already been removed or expired.',
                'back_label' => 'Create a new rotator',
            ]), 404);
        }

        respond_html(render_message_page($config, [
            'page_title' => 'Rotator unpublished',
            'headline' => 'The rotator was unpublished',
            'message' => 'Both the public and edit URLs were disabled and all saved text pieces were removed.',
            'back_label' => 'Create a new rotator',
        ]));
    }

    if ($method === 'GET' && preg_match('#^/cleanup/([A-Za-z0-9._-]+)$#', $path, $matches) === 1) {
        if (!hash_equals((string) $config['cleanup_key'], $matches[1])) {
            respond_text("Unauthorized.\n", 401);
        }

        $deletedCount = $service->purgeExpired();
        respond_text('Deleted rotators: ' . $deletedCount . "\n");
    }

    respond_html(render_message_page($config, [
        'page_title' => 'Not found',
        'headline' => 'Route not found',
        'message' => 'The page you requested does not exist.',
    ]), 404);
} catch (Throwable $exception) {
    respond_html(render_message_page($config, [
        'page_title' => 'Server error',
        'headline' => 'Something went wrong',
        'message' => 'The request could not be completed right now. Check your configuration and try again.',
    ]), 500);
}
