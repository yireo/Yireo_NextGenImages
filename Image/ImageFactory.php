<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Image;

use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManagerInterface;
use Yireo\NextGenImages\Util\UrlConvertor;

class ImageFactory
{
    public const SRCSET_DESCRIPTOR_REGEX = '/^(\d+w|(\d+|\d*\.\d+)x)$/D';

    public const QUERY_REGEX = '/^[A-Za-z0-9\-._~%!$&\'()*+;=:@\/?]+$/D';

    private ObjectManagerInterface $objectManager;

    private UrlConvertor $urlConvertor;

    /**
     * @param ObjectManagerInterface $objectManager
     * @param UrlConvertor $urlConvertor
     */
    public function __construct(
        ObjectManagerInterface $objectManager,
        UrlConvertor $urlConvertor
    ) {
        $this->objectManager = $objectManager;
        $this->urlConvertor = $urlConvertor;
    }

    /**
     * @param string $path
     * @return Image
     * @throws NoSuchEntityException
     */
    public function createFromPath(string $path): Image
    {
        $url = $this->urlConvertor->getUrlFromFilename($path);
        return $this->objectManager->create(Image::class, ['path' => $path, 'url' => $url]);
    }

    /**
     * @param array|string $url
     * @return Image
     * @throws FileSystemException
     */
    public function createFromUrl($url): Image
    {
        $urls = is_array($url) ? $url : [$url];
        // Use reset() to get first element regardless of key type. Without this, when srcSet images have
        // string key descriptors (e.g., '480w' => 'url'), $urls[0] returns null, making baseUrl empty
        // and breaking functionality. Cast to string to handle false (empty array) and null cases.
        $firstUrl = (string)reset($urls);
        $baseUrl = $this->cleanUrl($firstUrl);
        $query = $this->getQuery($firstUrl);
        $srcSet = $this->getSrcSet($urls);
        $path = $this->urlConvertor->getFilenameFromUrl($baseUrl);
        return $this->objectManager->create(
            Image::class,
            ['path' => $path, 'url' => $baseUrl, 'srcSet' => $srcSet, 'query' => $query]
        );
    }

    private function cleanUrl(string $url): string
    {
        return (string)preg_replace('/[?#].*$/s', '', $url);
    }

    private function getQuery(string $url): string
    {
        $query = (string)parse_url($url, PHP_URL_QUERY);
        if ($query === '' || !preg_match(self::QUERY_REGEX, $query)) {
            return '';
        }

        return $query;
    }

    private function getUrlWithQuery(string $url): string
    {
        $query = $this->getQuery($url);
        return $this->cleanUrl($url) . ($query !== '' ? '?' . $query : '');
    }

    private function getSrcSet(array $urls): string
    {
        $srcSetPieces = [];
        foreach ($urls as $key => $url) {
            if (is_int($key)) {
                $srcSetPieces[] = $this->getUrlWithQuery((string)$url);
                continue;
            }

            if (!preg_match(self::SRCSET_DESCRIPTOR_REGEX, $key)) {
                continue;
            }

            $srcSetPieces[] = $this->getUrlWithQuery((string)$url) . ' ' . $key;
        }
        
        return implode(',', $srcSetPieces);
    }
}
