<?php

/**
 * Plugin Name: 1min.ai Video Generator
 * Plugin URI: https://github.com/adamgreenwell/1min-ai-video
 * Description: Adds a `1min-ai/generate-video` Ability that generates a video from a text prompt via the 1min.ai AI Client provider and saves it to the Media Library. Independent, unofficial; companion to AI Provider for 1min.ai.
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * Requires Plugins: ai-provider-for-1min-ai, abilities-api
 * Version: 0.1.0
 * Author: Adam Greenwell
 * License: GPL-2.0-or-later
 * Text Domain: 1min-ai-video
 *
 * @package OneMinAiVideo
 */

declare(strict_types=1);

namespace OneMinAiVideo;

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Messages\Enums\MessageRoleEnum;

if (!defined('ABSPATH')) {
    return;
}

const ABILITY_NAME = '1min-ai/generate-video';
const CATEGORY = '1min-ai';
const PROVIDER = '1min-ai';
const DEFAULT_MODEL = 'hailuo';

/**
 * Registers the ability category.
 *
 * @since 0.1.0
 *
 * @return void
 */
function register_category(): void
{
    if (function_exists('wp_register_ability_category')) {
        wp_register_ability_category(CATEGORY, [
            'label' => __('1min.ai', '1min-ai-video'),
            'description' => __('Abilities backed by the 1min.ai provider.', '1min-ai-video'),
        ]);
    }
}
add_action('wp_abilities_api_categories_init', __NAMESPACE__ . '\\register_category');

/**
 * Registers the generate-video ability.
 *
 * @since 0.1.0
 *
 * @return void
 */
function register_ability(): void
{
    if (!function_exists('wp_register_ability')) {
        return;
    }

    wp_register_ability(ABILITY_NAME, [
        'label' => __('Generate video (1min.ai)', '1min-ai-video'),
        'description' => __(
            'Generates a video from a text prompt via 1min.ai and saves it to the Media Library.',
            '1min-ai-video'
        ),
        'category' => CATEGORY,
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'prompt' => [
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_textarea_field',
                    'description' => __('Text prompt describing the video to generate.', '1min-ai-video'),
                ],
                'model' => [
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                    'description' => __('Optional 1min.ai video model id (default: hailuo).', '1min-ai-video'),
                ],
            ],
            'required' => ['prompt'],
        ],
        'output_schema' => [
            'type' => 'object',
            'properties' => [
                'attachment_id' => [
                    'type' => 'integer',
                    'description' => __('Media Library attachment ID of the saved video.', '1min-ai-video'),
                ],
                'url' => [
                    'type' => 'string',
                    'description' => __('URL of the saved video.', '1min-ai-video'),
                ],
                'model' => [
                    'type' => 'string',
                    'description' => __('The model that generated the video.', '1min-ai-video'),
                ],
            ],
        ],
        'execute_callback' => __NAMESPACE__ . '\\execute',
        'permission_callback' => __NAMESPACE__ . '\\permission',
    ]);
}
add_action('wp_abilities_api_init', __NAMESPACE__ . '\\register_ability');

/**
 * Permission check: generating saves a video to the Media Library.
 *
 * @since 0.1.0
 *
 * @param array<string, mixed> $input The ability input.
 * @return bool|\WP_Error True if allowed, WP_Error otherwise.
 */
function permission($input)
{
    unset($input);
    if (!current_user_can('upload_files')) {
        return new \WP_Error(
            'insufficient_capabilities',
            __('You do not have permission to generate videos.', '1min-ai-video')
        );
    }

    return true;
}

/**
 * Generates a video via 1min.ai and sideloads it into the Media Library.
 *
 * @since 0.1.0
 *
 * @param array<string, mixed> $input The ability input.
 * @return array<string, mixed>|\WP_Error The result, or a WP_Error on failure.
 */
function execute($input)
{
    if (!class_exists(AiClient::class)) {
        return new \WP_Error('ai_client_missing', __('The WordPress AI Client is not available.', '1min-ai-video'));
    }

    $prompt = isset($input['prompt']) ? trim((string) $input['prompt']) : '';
    if ($prompt === '') {
        return new \WP_Error('missing_prompt', __('A prompt is required.', '1min-ai-video'));
    }
    $model = !empty($input['model']) ? (string) $input['model'] : DEFAULT_MODEL;

    try {
        $video_model = AiClient::defaultRegistry()->getProviderModel(PROVIDER, $model);
        $result = $video_model->generateVideoResult([
            new Message(MessageRoleEnum::user(), [new MessagePart($prompt)]),
        ]);
    } catch (\Throwable $e) {
        return new \WP_Error('generation_failed', $e->getMessage());
    }

    $candidates = $result->getCandidates();
    if (empty($candidates)) {
        return new \WP_Error('no_result', __('No video was generated.', '1min-ai-video'));
    }

    $file = $candidates[0]->getMessage()->getParts()[0]->getFile();
    $url = $file->isRemote() ? (string) $file->getUrl() : '';
    if ($url === '') {
        return new \WP_Error('no_video_url', __('The generated video had no URL.', '1min-ai-video'));
    }

    $attachment_id = sideload_video($url, $prompt);
    if (is_wp_error($attachment_id)) {
        return $attachment_id;
    }

    return [
        'attachment_id' => $attachment_id,
        'url' => (string) wp_get_attachment_url($attachment_id),
        'model' => $result->getModelMetadata()->getId(),
    ];
}

/**
 * Downloads the video URL and inserts it into the Media Library.
 *
 * @since 0.1.0
 *
 * @param string $url The video URL.
 * @param string $description The attachment description.
 * @return int|\WP_Error The attachment ID, or a WP_Error on failure.
 */
function sideload_video(string $url, string $description)
{
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $tmp = download_url($url, 120);
    if (is_wp_error($tmp)) {
        return $tmp;
    }

    $file_array = [
        'name' => 'onemin-ai-video-' . gmdate('YmdHis') . '.mp4',
        'tmp_name' => $tmp,
    ];

    $attachment_id = media_handle_sideload($file_array, 0, $description);
    if (is_wp_error($attachment_id)) {
        if (file_exists($tmp)) {
            wp_delete_file($tmp);
        }

        return $attachment_id;
    }

    return (int) $attachment_id;
}
