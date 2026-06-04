=== 1min.ai Video Generator ===
Contributors: adamgreenwell
Tags: ai, video-generation, 1min, abilities-api, media-library
Requires at least: 6.9
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate a video from a text prompt via 1min.ai and save it to the Media Library, exposed as a WordPress Ability.

== Description ==

This companion plugin registers a `1min-ai/generate-video` **Ability** (via the WordPress Abilities API) that turns a text prompt into a video using the **AI Provider for 1min.ai** connector, then saves the resulting clip to your Media Library and returns the attachment.

Because it is an Ability, it can be invoked from the REST API (`/wp-json/wp-abilities/v1/abilities/1min-ai%2Fgenerate-video/run`), WP-CLI, or any MCP client — no custom UI required.

Video generation is the connector's distinguishing capability; the core "AI" plugin has no built-in video feature, so this plugin provides the consumer that drives it.

**This is an independent, unofficial integration. It is not affiliated with, endorsed by, or sponsored by 1min.ai.** "1min.ai" is used only to describe compatibility.

**Requirements:**

* The **AI Provider for 1min.ai** plugin, active and configured with a 1min.ai API key.
* The **Abilities API** (the plugin, or WordPress core where available).
* A 1min.ai plan with text-to-video access.

== External services ==

This plugin generates video through the **1min.ai API** (by way of the AI Provider for 1min.ai connector) and **downloads the resulting video file from 1min.ai's storage** (`https://s3.us-east-1.amazonaws.com/asset.1min.ai/...`) to add it to your Media Library.

* **What is sent and when:** when the `1min-ai/generate-video` ability runs, your text prompt is sent to 1min.ai (through the connector) to generate a video; the generated video is then downloaded from 1min.ai's storage.
* **Why:** to generate the video and store it locally in the Media Library.
* **Terms & privacy:** see the 1min.ai Terms of Service (https://1min.ai/terms) and Privacy Policy (https://1min.ai/privacy).

== Installation ==

1. Install and configure **AI Provider for 1min.ai** (with your API key) and ensure the **Abilities API** is available.
2. Upload this plugin to `/wp-content/plugins/1min-ai-video/` and activate it.
3. The `1min-ai/generate-video` ability is now available via REST, WP-CLI, and MCP.

== Frequently Asked Questions ==

= How do I run it? =

Invoke the `1min-ai/generate-video` ability with a `prompt` (and an optional `model`, default `hailuo`) — for example via the Abilities REST endpoint, or programmatically. It returns the new attachment ID and URL.

= Why does it take so long? =

Text-to-video generation is synchronous and typically takes 1–2 minutes per clip. Invoke it from a context that tolerates a long-running request.

= Who can run it? =

Users with the `upload_files` capability, since the video is saved to the Media Library.

== Changelog ==

= 0.1.0 =

* Initial release: the `1min-ai/generate-video` Ability — turn a text prompt into a Media Library video via 1min.ai.
