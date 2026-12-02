<?php
declare(strict_types=1);

namespace Yireo\NextGenImages\Util;

use DOMElement;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\View\Asset\File\NotFoundException;
use Yireo\NextGenImages\Block\PictureFactory;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Image\ImageFactory;

class HtmlReplacer
{
    private const MARKER_CODE = 'data-yireo-ngi-marker';

    private const SKIP_ATTRIBUTE = 'data-nextgenimages-skip';

    // Quotes only delimit an attribute value directly after "=", so stray quotes can't make a match overrun
    private const IMAGE_TAG_BODY_REGEX = '(?>=\s*"[^"]*"|=\s*\'[^\']*\'|[^>])*+';

    private const CSS_BACKGROUND_SCAN_REGEX = '/<!--.*?-->|<(script|style|textarea)\b.*?<\/\1\s*>|<[a-z][^\s\/>]*'
        .self::IMAGE_TAG_BODY_REGEX.'>/is';

    private const TAG_ATTRIBUTE_REGEX = '/(?<=\s)([^\s"\'>\/=]+)(?:(\s*=\s*)("[^"]*"|\'[^\']*\'|[^\s>]*))?/';

    private const CSS_BACKGROUND_DECLARATION_REGEX = '/(?<![\w-])background(?:-image)?\s*:([^;]*)/i';

    private const CSS_URL_REGEX = '/url\(\s*(["\']?)([\w\/.~%+:@-]+)\1\s*\)/i';

    private const CSS_SAFE_URL_REGEX = '/^[\w\/.~%+:@-]+$/';

    private const PAGEBUILDER_BACKGROUND_RULE_REGEX = '/(\.background-image-[0-9a-f]+\s*\{)([^{}<]*)\}/i';

    /**
     * @var UrlConvertor
     */
    private $urlConvertor;

    /**
     * @var ImageCollector
     */
    private $imageCollector;

    /**
     * @var PictureFactory
     */
    private $pictureFactory;

    /**
     * @var ImageFactory
     */
    private $imageFactory;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var DomUtils
     */
    private $domUtils;

    /**
     * @var string
     */
    private $markerPrefix;

    /**
     * @var array<string, string[]>
     */
    private $cssImageSetCache = [];

    /**
     * Constructor.
     *
     * @param UrlConvertor $urlConvertor
     * @param ImageCollector $imageCollector
     * @param PictureFactory $pictureFactory
     * @param ImageFactory $imageFactory
     * @param Config $config
     * @param DomUtils $domUtils
     */
    public function __construct(
        UrlConvertor $urlConvertor,
        ImageCollector $imageCollector,
        PictureFactory $pictureFactory,
        ImageFactory $imageFactory,
        Config $config,
        DomUtils $domUtils
    ) {
        $this->urlConvertor = $urlConvertor;
        $this->imageCollector = $imageCollector;
        $this->pictureFactory = $pictureFactory;
        $this->imageFactory = $imageFactory;
        $this->config = $config;
        $this->domUtils = $domUtils;
        $this->markerPrefix = bin2hex(random_bytes(4));
    }

    /**
     * @param string $html
     * @return string
     */
    public function replace(string $html): string
    {
        $originalHtml = $html;
        $html = $this->replaceInlineCssBackgroundImages($html);
        $html = $this->addImageMarkersToHtml($html);
        if ($html === null) {
            return $originalHtml;
        }

        $html = $this->replaceImageTags($html);

        return $this->removeImageMarker($html) ?? $originalHtml;
    }

    /**
     * @param string $html
     * @return string
     */
    private function replaceImageTags(string $html): string
    {
        if (empty($html)) {
            return $html;
        }

        $html = '<yireo_nextgenimages>'.$html.'</yireo_nextgenimages>';

        $document = $this->domUtils->htmlToDOMDocument($html);
        $images = $document->getElementsByTagName('img');
        $imageTags = $this->getMarkedImageTags($html);

        $replacements = [];
        foreach ($images as $image) {
            $imageHtml = $imageTags[$image->getAttribute(self::MARKER_CODE)] ?? '';
            if (empty($imageHtml) || !$this->isSafeImageTag($imageHtml)) {
                continue;
            }

            $pictureHtml = $this->getPictureHtmlFromImage($image, $imageHtml);
            if (!empty($pictureHtml)) {
                $replacements[$imageHtml] = $pictureHtml;
            }
        }
        $html = strtr($html, $replacements);

        $html = str_replace('<yireo_nextgenimages>', '', $html);
        $html = str_replace('</yireo_nextgenimages>', '', $html);

        return $html;
    }

    /**
     * @param string $html
     * @return string[]
     */
    private function getMarkedImageTags(string $html): array
    {
        $regex = '/<img '.self::MARKER_CODE.'="('.preg_quote($this->markerPrefix, '/').'-\d+)"'
            .self::IMAGE_TAG_BODY_REGEX.'>/i';
        if (!preg_match_all($regex, $html, $matches)) {
            return [];
        }

        $imageTags = [];
        foreach ($matches[1] as $index => $imageMarker) {
            $imageTags[$imageMarker] = $matches[0][$index];
        }

        return $imageTags;
    }

    /**
     * @param string $imageHtml
     * @return bool
     */
    private function isSafeImageTag(string $imageHtml): bool
    {
        $unquotedHtml = preg_replace('/=\s*(?:"[^"]*"|\'[^\']*\')/', '=', substr($imageHtml, 1));

        return $unquotedHtml !== null && strpos($unquotedHtml, '<') === false;
    }

    /**
     * @param DOMElement $image
     * @param string $imageHtml
     * @return string
     */
    private function getPictureHtmlFromImage(DOMElement $image, string $imageHtml): string
    {
        if ($image->hasAttribute(self::SKIP_ATTRIBUTE) || !$this->isAllowedByParentNode($image)) {
            return '';
        }

        $imageUrls = $this->getImageUrlsFromElement($image);
        if (empty($imageUrls)) {
            return '';
        }

        try {
            $originalImage = $this->imageFactory->createFromUrl($imageUrls);
        } catch (NotFoundException|FileSystemException $exception) {
            return '';
        }

        $images = $this->imageCollector->collectFromImage($originalImage);
        if (empty($images)) {
            return '';
        }

        $pictureBlock = $this->pictureFactory->create(
            $originalImage,
            $images,
            $imageHtml,
            $this->getSrcAttributeFromElement($image)
        );

        return $pictureBlock->toHtml();
    }

    /**
     * @param DOMElement $image
     * @return string|string[]
     */
    private function getImageUrlsFromElement(DOMElement $image)
    {
        $imageSrcSet = $image->getAttribute('srcset');
        if ($imageSrcSet) {
            return $this->getImageUrlsFromSrcSet($imageSrcSet);
        }

        return $this->getImageUrlFromElement($image);
    }

    /**
     * @param string $srcSet
     * @return string[]
     */
    private function getImageUrlsFromSrcSet(string $srcSet): array
    {
        $imageUrls = [];
        foreach (explode(',', $srcSet) as $srcSetImage) {
            $srcSetImage = trim($srcSetImage, " \f\n\r\t\v\x00");
            if ($srcSetImage === '') {
                continue;
            }

            $pieces = preg_split('/\s+/', $srcSetImage);
            if ($pieces === false || count($pieces) > 2) {
                continue;
            }

            if (!isset($pieces[1])) {
                $imageUrls[0] = $pieces[0];
                continue;
            }

            if (!preg_match(ImageFactory::SRCSET_DESCRIPTOR_REGEX, $pieces[1])) {
                continue;
            }

            $imageUrls[$pieces[1]] = $pieces[0];
        }

        return $imageUrls;
    }

    /**
     * @param string $html
     * @return string|null
     */
    private function addImageMarkersToHtml(string $html): ?string
    {
        $i = 0;

        return preg_replace_callback(
            '/<img(?=[\s\/>])'.self::IMAGE_TAG_BODY_REGEX.'>/i',
            function ($matches) use (&$i) {
                $i++;
                $marker = ' '.self::MARKER_CODE.'="'.$this->markerPrefix.'-'.$i.'"';

                return preg_replace('/^<img/i', '$0'.$marker, $matches[0], 1) ?? $matches[0];
            },
            $html
        );
    }

    /**
     * @param string $html
     * @return string|null
     */
    private function removeImageMarker(string $html): ?string
    {
        return preg_replace('/ '.self::MARKER_CODE.'="'.preg_quote($this->markerPrefix, '/').'-\d+"/', '', $html);
    }

    /**
     * @param DOMElement $node
     * @return bool
     */
    private function isAllowedByParentNode(DOMElement $node): bool
    {
        $parentNode = $node->parentNode;
        if (empty($parentNode) || empty($parentNode->tagName)) {
            return false;
        }

        return !in_array($parentNode->tagName, ['picture', 'source', 'textarea']);
    }

    /**
     * @param string $imageUrl
     * @return bool
     */
    private function isAllowedByImageUrl(string $imageUrl): bool
    {
        if (empty($imageUrl)) {
            return false;
        }

        if (!preg_match('/\.(jpg|jpeg|png)(?=$|[?#\'"])/i', $imageUrl)) {
            return false;
        }

        if (preg_match('/^data:/', $imageUrl)) {
            return false;
        }

        if (!$this->urlConvertor->isLocal($imageUrl)) {
            return false;
        }

        if (strpos($imageUrl, '/media/captcha/') !== false) {
            return false;
        }

        return true;
    }

    /**
     * @param string $html
     * @return string
     */
    private function replaceInlineCssBackgroundImages(string $html): string
    {
        if (false === $this->config->convertCssBackgrounds()) {
            return $html;
        }

        if (stripos($html, 'background') === false || stripos($html, 'url(') === false) {
            return $html;
        }

        return preg_replace_callback(
            self::CSS_BACKGROUND_SCAN_REGEX,
            function (array $matches): string {
                if (!empty($matches[1]) && strtolower($matches[1]) === 'style') {
                    return $this->replacePageBuilderBackgroundsInStyleElement($matches[0]);
                }

                if (!empty($matches[1]) || str_starts_with($matches[0], '<!--')) {
                    return $matches[0];
                }

                return $this->replaceStyleAttributeInTag($matches[0]);
            },
            $html
        ) ?? $html;
    }

    /**
     * @param string $styleElement
     * @return string
     */
    private function replacePageBuilderBackgroundsInStyleElement(string $styleElement): string
    {
        if (stripos($styleElement, '.background-image-') === false) {
            return $styleElement;
        }

        return preg_replace_callback(
            self::PAGEBUILDER_BACKGROUND_RULE_REGEX,
            function (array $matches): string {
                return $matches[1].$this->replaceBackgroundsInStyle($matches[2], "'").'}';
            },
            $styleElement
        ) ?? $styleElement;
    }

    /**
     * @param string $tag
     * @return string
     */
    private function replaceStyleAttributeInTag(string $tag): string
    {
        if (stripos($tag, 'style') === false) {
            return $tag;
        }

        return preg_replace_callback(
            self::TAG_ATTRIBUTE_REGEX,
            function (array $matches): string {
                $value = $matches[3] ?? '';
                $quote = $value[0] ?? '';
                if (strtolower($matches[1]) !== 'style' || ($quote !== '"' && $quote !== "'")) {
                    return $matches[0];
                }

                $style = substr($value, 1, -1);
                $newStyle = $this->replaceBackgroundsInStyle($style, $quote === '"' ? "'" : '"');

                return $matches[1].$matches[2].$quote.$newStyle.$quote;
            },
            $tag
        ) ?? $tag;
    }

    /**
     * @param string $style
     * @param string $quote
     * @return string
     */
    private function replaceBackgroundsInStyle(string $style, string $quote): string
    {
        if (stripos($style, 'image-set(') !== false) {
            return $style;
        }

        return preg_replace_callback(
            self::CSS_BACKGROUND_DECLARATION_REGEX,
            function (array $matches) use ($quote): string {
                if (substr_count(strtolower($matches[1]), 'url(') !== 1
                    || !$this->isSingleBackgroundLayer($matches[1])
                ) {
                    return $matches[0];
                }

                if (!preg_match(self::CSS_URL_REGEX, $matches[1], $urlMatches)) {
                    return $matches[0];
                }

                $imageSet = $this->getCssImageSet($urlMatches[2], $quote);
                if ($imageSet === '') {
                    return $matches[0];
                }

                $important = stripos($matches[1], '!important') !== false ? ' !important' : '';

                return rtrim($matches[0], " \f\n\r\t\v\x00").'; background-image: '.$imageSet.$important;
            },
            $style
        ) ?? $style;
    }

    private function isSingleBackgroundLayer(string $value): bool
    {
        if (!str_contains($value, ',')) {
            return true;
        }

        if (str_contains($value, '/*') || str_contains($value, '\\')) {
            return false;
        }

        $depth = 0;
        $quote = '';
        for ($i = 0, $length = strlen($value); $i < $length; ++$i) {
            $char = $value[$i];
            if ($quote !== '') {
                if ($char === $quote) {
                    $quote = '';
                }
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '(') {
                ++$depth;
            } elseif ($char === ')') {
                if (--$depth < 0) {
                    return false;
                }
            } elseif ($char === ',' && $depth === 0) {
                return false;
            }
        }

        return $depth === 0 && $quote === '';
    }

    /**
     * @param string $imageUrl
     * @param string $quote
     * @return string
     */
    private function getCssImageSet(string $imageUrl, string $quote): string
    {
        if (!array_key_exists($imageUrl, $this->cssImageSetCache)) {
            $this->cssImageSetCache[$imageUrl] = $this->getCssImageSetCandidates($imageUrl);
        }

        $candidates = $this->cssImageSetCache[$imageUrl];
        if (empty($candidates)) {
            return '';
        }

        $items = [];
        foreach ($candidates as $url => $mimetype) {
            $items[] = 'url('.$quote.$url.$quote.') type('.$quote.$mimetype.$quote.')';
        }

        return 'image-set('.implode(', ', $items).')';
    }

    /**
     * @param string $imageUrl
     * @return string[]
     */
    private function getCssImageSetCandidates(string $imageUrl): array
    {
        if (!$this->isAllowedByImageUrl($imageUrl)) {
            return [];
        }

        try {
            $originalImage = $this->imageFactory->createFromUrl($imageUrl);
        } catch (NotFoundException|FileSystemException $exception) {
            return [];
        }

        $originalMimetype = $originalImage->getMimetype();
        $candidates = [];
        foreach ($this->imageCollector->collectFromImage($originalImage) as $image) {
            $url = $image->getUrl();
            $mimetype = $image->getMimetype();
            if ($mimetype === $originalMimetype || !preg_match(self::CSS_SAFE_URL_REGEX, $url)) {
                continue;
            }

            $candidates[$url] = $mimetype;
        }

        if (empty($candidates)) {
            return [];
        }

        $candidates[$imageUrl] = $originalMimetype;

        return $candidates;
    }

    /**
     * @param DOMElement $image
     * @return string
     */
    private function getImageUrlFromElement(DOMElement $image): string
    {
        $attributes = $this->getAllowedSrcAttributes();

        $imageUrl = '';
        foreach ($attributes as $attribute) {
            $imageUrl = $image->getAttribute($attribute);
            if (!empty($imageUrl)) {
                break;
            }
        }

        if (!$this->isAllowedByImageUrl($imageUrl)) {
            return '';
        }

        return $imageUrl;
    }

    /**
     * @param DOMElement $image
     * @return string
     */
    private function getSrcAttributeFromElement(DOMElement $image): string
    {
        $attributes = $this->getAllowedSrcAttributes();
        foreach ($attributes as $attribute) {
            $imageUrl = $image->getAttribute($attribute);
            if (!empty($imageUrl)) {
                return $attribute;
            }
        }

        return 'src';
    }

    /**
     * @return string[]
     */
    private function getAllowedSrcAttributes(): array
    {
        return [
            'src',
            'data-src',
            ':src',
            ':data-src',
        ];
    }
}
