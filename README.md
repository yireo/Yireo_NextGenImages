# Magento 2 module for NextGenImages

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/yireo/magento2-next-gen-images)

</div>
<!-- badges.specs.end -->

This module adds next-gen image support to Magento 2. Please note that this is a base extension for other extensions to use. See [Yireo_Webp2](https://github.com/yireo/Yireo_Webp2) for details.

**WARNING: If you are using Hyva and want to use the latest version of this module, remove  `Hyva_YireoNextGenImages`.**

## Development
This module features some settings and info panels in the Magento Store Configuration. But the major feature is a plugin on the `Layout` that scans for HTML `<img/>` tags to convert them into `<picture/>` tags with sources for alternative image formats.

A module `Foo_Bar` could add a `etc/di.xml` file to add a new convertor (a class implementing `\Yireo\NextGenImages\Convertor\ConvertorInterface`) to the convertor listing:

```xml
<?xml version="1.0"?>
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:ObjectManager/etc/config.xsd">
    <type name="Yireo\NextGenImages\Convertor\ConvertorListing">
        <arguments>
            <argument name="convertors" xsi:type="array">
                <item name="foobar" xsi:type="object">Foo\Bar\Convertor</item>
            </argument>
        </arguments>
    </type>
</config>
```

# FAQ
### Can I skip lazy loading of images?
Yes, just add `fetchpriority="high"` to the image HTML of your choice.

### Are PageBuilder background images (including mobile images) converted?
Yes, as long as the setting **Convert CSS backgrounds** (`yireo_nextgenimages/settings/convert_css_backgrounds`) is enabled. This setting is disabled by default. PageBuilder renders the desktop and mobile background images of rows, banners and sliders as `background-image: url(...)` in a `<style>` block, using a generated class `.background-image-<id>`. Both rules get an additional `image-set()` declaration (see below), so browsers keep using the original image when they don't support the converted format.

### Can I prevent a specific image from being converted into a `<picture>` element?
Yes, add the attribute `data-nextgenimages-skip` to the image HTML:

```html
<img src="/media/foo.jpg" alt="Foo" data-nextgenimages-skip>
```

To skip an entire page, add the XML layout handle `nextgenimages_skip` (or `webp_skip`) to it, for example with `<update handle="nextgenimages_skip"/>`. Image HTML inside a `<script>` (like `var html = '<img src="...">';`) or a `<textarea>` is never converted.

### Can I call upon the convertor directly?
Yes, you can. You can inject the class `Yireo\NextGenImages\Image\ImageCollector` as a block argument via the XML layout (or alternatively use the LokiComponents `$viewModelFactory` or the Hyva `$viewModels` to instantiate it) and then call upon it as follows:

```php
$images = $this->imageCollector->collect($imageUrl);
```

### Are CSS background images supported?
Partially. When the experimental setting **Convert CSS backgrounds** is enabled, a `background` or `background-image` declaration in an inline `style` attribute with a single local JPG or PNG image gets an additional `image-set()` declaration:

```html
<div style="background-image: url(/media/foo.jpg); background-image: image-set(url('/media/foo.jpg.webp') type('image/webp'), url('/media/foo.jpg') type('image/jpeg'));"></div>
```

Browsers without `image-set()` support ignore the second declaration and keep using the original image. CSS files, `<style>` elements (except the PageBuilder background rules), scripts, Alpine `:style` bindings and multiple backgrounds are not converted.

### How are the next-gen images named?
With the setting **Add image hash** disabled (default), the next-gen image keeps the full source filename and adds the new extension: `foo.jpg` becomes `foo.jpg.webp` and `foo.png` becomes `foo.png.webp`. With the setting enabled, the source extension is replaced by a hash of the source path: `foo-<crc32>.webp`.

Up to version 0.5.18, a hashless target name dropped the source extension (`foo.webp`), so `foo.jpg` and `foo.png` in the same folder overwrote each other's next-gen image. After upgrading, images are converted once more under the new name. The old `foo.webp` files are no longer used and can be removed. If you have webserver rules that map `foo.jpg` to `foo.webp` yourself, update them to `foo.jpg.webp`.

# Roadmap
- Move CLI into separate module
- Move frontend into separate module
- Create GraphQL support
- Add more next gen image formats
    - JPEG 2000
    - HEIC
    - AVIF
    - JPEG XL
    - WebP2

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_NextGenImages/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_NextGenImages/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_NextGenImages/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_NextGenImages/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/yireo/Yireo_NextGenImages/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
