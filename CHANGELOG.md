# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.6.2] - 22 December 2026
### Fixed
- Hyvä product pages without a callable `initConfigurableOptions()` no longer throw a JavaScript error (#107).

## [0.6.1] - 10 December 2026
### Fixed
- Inline CSS backgrounds with multiple layers (like a gradient over an image) are no longer broken by the `image-set()` replacement (#106)
- Hyvä: custom gallery templates without a global `initGallery()` function no longer throw a ReferenceError (yireo/Yireo_Webp2#183)

## [0.6.0] - 01 December 2026
### Added
- Add `image-set()` with the original image as fallback to inline CSS backgrounds and to PageBuilder desktop and mobile background images, instead of replacing the image URL everywhere in the block (#5)
- Allow excluding a single image from conversion with the `data-nextgenimages-skip` attribute
- Add next-gen image URLs (like `src_webp`) to cart item images in the cart customer data, for client-side rendered minicarts
- Hyvä: support product listing swatch images on all Hyvä pages (search results, product widgets) and dispatch the new event `yireo-nextgenimages-product-item-image-update` (#89)

### Changed
- Keep the source extension in target filenames when the image hash is disabled (`photo.jpg.webp`), so a jpg and png with the same basename no longer overwrite each other; existing hashless images are regenerated once (#94)
- Require `magento/module-checkout`

### Fixed
- Build correct media and static URLs when `pub/media` or `pub/static` is a symlink, instead of falling back to the web URL with store code (#102)
- Remote storage: resolve `pub/media` and `pub/static` paths via the remote media and static directories (#100)
- Keep the resize query string (like `?width=320`) of optimized catalog images, so WebP/AVIF sources are no longer full-size images
- Stray quotes or apostrophes in img tags no longer break following HTML and inline scripts (#86)
- Skip images inside textarea and image URLs that are already converted
- Hyvä scripts are no longer broken by Magento's HTML minifier (#104)
- Console commands return proper exit codes and report image errors instead of throwing
- Log messages when logging is enabled without debugging, and render the picture debug comment only in debug mode
- Strip source file extensions case-insensitively

## [0.5.18] - 24 November 2026
### Security
- Confine paths resolved from image URLs to the public folder, reject stream wrapper URLs (phar, php, file, data) and block protected media folders like media/customer and media/downloadable
- Keep cached images inside the media cache directory and only accept a cache directory setting within media/ without `..` segments
- Escape all attributes of generated picture and source tags (srcset, sizes, media, type, class, width, height) and only accept valid srcset descriptors
- Escape output in the admin configuration templates and protect the configuration with its own ACL resource
- Prevent object injection via unserialize of the temporary file copier
- Only process Alpine block HTML for exact X-Alpine-Request header values, once per outermost block
- Do not match tags that merely start with img, and use a random marker when replacing images in HTML

### Added
- Add srcset support for remote storage (#95)
- Serve WebP images for image swatches in Luma and Hyvä

### Changed
- Render inline scripts via SecureHtmlRenderer so they receive a CSP nonce, dropping the yireo/magento2-csp-utilities dependency

### Fixed
- Never break saving a product image when conversion fails, and skip images that can not be resolved
- Do not add a second loading attribute when the img tag already has one (#99)
- Speed up replacing images in the HTML of pages with many images (#91, #93)
- Remote storage: only move images of the target format, remember remote file checks during the request, and fall back to the original image when the source is missing
- Keep folders like media/publications intact in the cache path, and pass explicit characters to trim() for PHP 8.6 compatibility

## [0.5.17] - 16 November 2026
### Fixed
- Detect AVIF mimetype instead of falling back to PNG
- Resolve cache directory relative to pub folder
- Import Escaper class used in picture template docblock

## [0.5.16] - 18 October 2026
### Fixed
- Fall back to first srcset image without default descriptor
- Keep img tags with a ">" in an attribute intact
- Detect target format per convertor
- Download each remote image only once per request
- Map paths when local folders do not exist
- Handle remote errors and staged files in file plugin
- Remove duplicate import in picture template
- Add test coverage for remote storage support (PR #95)
- Set dependency with `symfony/console` to v5, v6 or v7
- Remove background of sponsoring box for Nebula compat
- Swatches fix for category pages
- WIP for better support configurable options
- Add support for converting pictures with src-sets

## [0.5.15] - 22 October 2025
### Fixed
- Fix PHP call
- Add helper-method for fetching GdImage

## [0.5.14] - 24 July 2025
### Fixed
- Add `Yireo_IntegrationTestHelper` as dep
- Allow replacing images in AJAX (AHAH) requests as well
- Add PHP 8.4 testing

## [0.5.13] - 23 April 2025
### Fixed
- Fix issue with `str_contains` under PHP 7.4
- Fixed implicitly declared nullable arguments, improves compatibility with PHP 8.4

## [0.5.12] - 19 February 2025
### Fixed
- Issue with `LIBXML_HTML_NOIMPLIED` and templates with multiple roots Yireo_Webp2#175

## [0.5.11] - 11 February 2025
### Fixed
- Fix possible warning with DOM loading

## [0.5.10] - 11 December 2024
### Fixed
- Fix issues from #83
- Better integration tests

## [0.5.9] - 4 December 2024
### Fixed
- Masks and unmasks angle brackets quotes #83 @wilfriedwolf
- Command next-gen-images:convert not working if images are on shared folders #80 @wilfriedwolf

## [0.5.8] - 24 October 2024
### Fixed
- Add funding

## [0.5.7] - 26 August 2024
### Fixed
- Wrong composer dependencies

## [0.5.6] - 23 August 2024
### Fixed
- Cast string as return type

## [0.5.5] - 23 August 2024
### Fixed
- Add CSP nonces to inline scripts

## [0.5.4] - 9 August 2024
### Fixed
- Only re-use limited set of HTML attributes for source-tags #78

## [0.5.3] - 22 May 2024
### Fixed
- Make sure that HTML attribute values with double-quotes are still working #77

## [0.5.2] - 4 April 2024
### Fixed
- Compatibility with Magento >=2.4.7-beta3

## [0.5.1] - 27 February 2024
### Fixed
- Add warning about `Hyva_YireoNextGenImages` because docs are not read
- Check for image extension in entire url instead of only at the end #72 @jesperingels
- Remove data-src and data-srcset from original attributes in sources
- Remove all whitespaces in image output
- Fix broken integration tests due to modified constructor
- Add relative-path of source image to target-path if target is cache-folder #62 @rommelfreddy

## [0.5.0] - 22 September 2023
### Added
- Dispatch all-purpose Hyva `gallery-init` event to modify component data
- Allow to configure skipped layout handles via DI type of `ShouldModifyOutput`

### Fixed
- Fix issue where image is not replaced with `img` tag opening plus newline
- Field in admin is `cache_directory_path` instead of `cache_directory` #154
- Quick hack for supporting `/pub/` in URLs

## [0.4.1] - 15 August 2023
### Fixed
- Make sure only PNG and JPG are being picked up

### Added
- Moved Hyva compatibility module features into this module, deprecating the compat mod

## [0.4.0] - 16 March 2023
### Fixed
- Fixed HTTPS links being reset to HTTP links due to "normalization"
- Simplify normalization without HTTP/HTTPS reset

### Added
- Option `convert_css_backgrounds` to convert images in CSS backgrounds as well #25 (@rommelfreddy)

## [0.3.18] - 05 March 2023
### Fixed
- Fix deprecated dynamic property

## [0.3.17] - 05 March 2023
### Fixed
- Fix PHP 7.3 issue
- Bump composer requirement to PHP 7.3

## [0.3.16] - 01 March 2023
### Fixed
- Make image cache path `/media/nextgenimages/` configurable

## [0.3.15] - 28 February 2023
### Fixed
- Remove duplicate source that matches original image
- Also convert `data-src` when present
- Support URLs from multiple Store Views
- Ajax response plugin gets incorrect gallery images #55 @joe-vortex

## [0.3.14] - 27 February 2023
### Fixed
- Prevent `img` in script from being parsed #133

## [0.3.13] - 27 February 2023
### Fixed
- Fix for PHP 8.2 deprecated `mb_convert_encoding` #57 @hostep

## [0.3.12] - 10 January 2023
### Fixed
- Remove loading="lazy" when fetchpriority="high" is present #53 @jesperingels

## [0.3.11] - 24 October 2022
### Fixed
- Error 'Argument #1 () must not be empty' on PHP 8 #36 @khoimm92

## [0.3.10] - 3 July 2022
### Fixed
- Don't display image timestamp if no image is there
- Allow for multiple img tags on a row
- Switch from complex regex to easier DOMDocument search
- Issue with integration tests and Monolog 2.7
- Add GitHub Actions composer cacheq

## [0.3.9] - 29 June 2022
### Fixed
- Normalize base URL as well
- Change html_entity_decode into escaper for PHPCS

## [0.3.8] - 29 June 2022
### Fixed
- Make sure to keep HTTPS URLs for media intact
- Convert static files into static URLs properly

## [0.3.7] - 29 June 2022
### Fixed
- Normalized URLs don't match anymore with media URL and static URL (WebP #122)

## [0.3.6] - 27 June 2022
### Fixed
- Handle URLs starting without protocol (//) in a better way (#34)

## [0.3.5] - 12 June 2022
### Fixed
- Strip query string from source image URL (@theuargb)

## [0.3.4] - 7 June 2022
### Fixed
- Make sure non-existing sources don't throw exceptions

## [0.3.3] - 2 June 2022
### Fixed
- Do not edit gallery JSON when module is disabled

## [0.3.2] - 21 May 2022
### Fixed
- Fix URL-to-file conversion for URL-decoded URLs
- Respect native lazy loading attribute #29 (@pointia)

## [0.3.1] - 19 May 2022
### Fixed
- Set sane defaults for all configuration values
- Check if extension is enabled for plugin #30 (@artbambou)

### Added
- Beautify console output

## [0.3.0] - 4 May 2022
### Fixed
- Same WebP image for example.jpg and example.jpeg
- Improve translating static file URLs into filenames
- Add event observer to make sure blocks with non-zero TTL are parsed when FPC is enabled
- Fix issues with Product Swatches

### Added
- Various unit tests
- Live testing for better testing
- Moved AJAX plugin for swatches from WebP extension to NextGenImages
- New config option for target directory
- New config option for adding an unique hash for target images
- Implement hash when creating target images

## [0.2.13] - 10 December 2021
### Fixed
- isNewerThan method is not reached when the converted image already exists (@peteracs)

## [0.2.12] - 10 November 2021
### Added
- Allow file driver interface to be overwritten

## [0.2.11] - 26 October 2021
### Fixed
- Make sure non-self-breaking sources don't break

## [0.2.10] - 17 August 2021
### Fixed
- Prevent file check from reading whole file (performance issue)

## [0.2.9] - 17 August 2021
### Fixed
- Fatal Error on swatches AJAX call

### Removed
- DummyConvertor with DI preference
- UrlReplacer used only in CorrectImagesInAjaxResponse

## [0.2.8] - 17 August 2021
### Fixed
- Wrap exceptions so they don't appear in frontend
- Prevent non-existing files from throwing NotFoundException

## [0.2.7] - 13 August 2021
### Fixed
- Be more helpful when non-existing image is used in convert command
- Make sure UrlConvertor throws error properly (@Quazz)

## [0.2.6] - 13 August 2021
### Fixed
- Exception was supplied `Phrase` instead of string

## [0.2.5] - 12 August 2021
### Fixed
- Remove debugging info

## [0.2.4] - 12 August 2021
### Fixed
- Make sure plugin ConvertAfterImageSave still respects original return value

### Added
- Additional debug options for CLI command
- Support for media URL different from base URL (like CDNs)

## [0.2.3] - 7 July 2021
### Fixed
- Add current store to all methods
- Make sure ConvertorListing works even though no convertor is available
- Hide all other fields if setting "Enabled" is set to 0
- Make sure plugins are off when module is configured to be disabled

## [0.2.2] - 29 June 2021
### Fixed
- Make sure CLI converts images with their absolute path
- Only convert image URLs matching the Magento base URL [@tdgroot]

## [0.2.1] - 9 March 2021
### Fixed
- Fix Dummy convertor to prevent compilation error

## [0.2.0] - 9 March 2021
### Added
- New option to try to convert on saving
- Add console command for converting images manually
- Add command to test for URIs quickly
- Update convertor to make second arg optional

## [0.1.1] - 15 February 2021
### Fixed
- Fix composer version
- Fix word "Logging" in config options

## [0.1.0] - 15 February 2021
### Added
- Enhance debugger with logging option
- Add logging with every exception

## [0.0.6] - 7 January 2021
### Fixed
- Reimplement `data-src` (PR 51 from the `Yireo_Webp2` module)

## [0.0.5] - 3 December 2020
### Fixed
- Add dummy convertor with DI preference
- Replace all WebP deps with NextGenImages deps

## [0.0.4] - 2 December 2020
### Fixed
- Re-add dep with WebP2 in controller

## [0.0.3] - 2 December 2020
### Fixed
- Remove deps with WebP2 module
- Add missing Browser class

## [0.0.2] - 30 November 2020
### Added
- Methods to added to ConvertorInterface

### Removed
- Remove duplicate DI.xml (and add docs for this)

## [0.0.1] - 30 November 2020
### Added
- Initial release together with Yireo WebP2
