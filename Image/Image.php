<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Image;

use GdImage;

class Image
{
    /**
     * @var string
     */
    private $path;

    /**
     * @var string
     */
    private $url;

    /**
     * @var ?string
     */
    private $srcSet = null;

    /**
     * @var string
     */
    private $query = '';

    /**
     * @param string $path
     * @param string $url
     * @param ?string $srcSet
     * @param string $query
     */
    public function __construct(
        string $path,
        string $url,
        ?string $srcSet = null,
        string $query = ''
    ) {
        $this->path = $path;
        $this->url = $url;
        $this->srcSet = $srcSet;
        $this->query = $query;
    }

    /**
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @return string
     */
    public function getUrl(): string
    {
        if ($this->query === '') {
            return $this->url;
        }

        return $this->url.'?'.$this->query;
    }

    /**
     * @return string
     */
    public function getQuery(): string
    {
        return $this->query;
    }

    /**
     * @param string $query
     */
    public function setQuery(string $query): void
    {
        $this->query = $query;
    }

    /**
     * @return ?string
     */
    public function getSrcSet(): ?string
    {
        return $this->srcSet;
    }
    
    /**
     * @param ?string
     */
    public function setSrcSet(?string $srcSet): void
    {
        $this->srcSet = $srcSet;
    }
    
    /**
     * @return string
     */
    public function getMimetype(): string
    {
        return 'image/' . $this->getCode();
    }

    /**
     * @return string
     */
    public function getCode(): string
    {
        if (preg_match('/.gif$/i', $this->getPath())) {
            return 'gif';
        }

        if (preg_match('/.(jpeg|jpg)$/i', $this->getPath())) {
            return 'jpeg';
        }

        if (preg_match('/.webp$/i', $this->getPath())) {
            return 'webp';
        }

        if (preg_match('/.avif$/i', $this->getPath())) {
            return 'avif';
        }

        return 'png';
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->getUrl();
    }

    public function getGdImage(): ?GdImage
    {
        if (false === file_exists($this->getPath())) {
            return null;
        }

        if (str_ends_with($this->getPath(), '.jpeg') || str_ends_with($this->getPath(), '.jpg')) {
            return imagecreatefromjpeg($this->getPath());
        }

        if (str_ends_with($this->getPath(), '.png')) {
            return imagecreatefrompng($this->getPath());
        }

        return null;
    }
}
