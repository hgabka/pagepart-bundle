<?php

namespace Hgabka\PagePartBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Hgabka\MediaBundle\Entity\Media;
use Hgabka\PagePartBundle\Form\VideoPagePartAdminType;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'hg_page_part_video_page_parts')]
class VideoPagePart extends AbstractPagePart
{
    #[ORM\ManyToOne(targetEntity: Media::class)]
    #[ORM\JoinColumn(name: 'media_id', referencedColumnName: 'id')]
    #[Assert\NotBlank]
    protected ?Media $media = null;

    public function __toString(): string
    {
        return $this->media?->getUrl() ?? '';
    }

    public function getMedia(): ?Media
    {
        return $this->media;
    }

    public function setMedia(?Media $media): self
    {
        $this->media = $media;

        return $this;
    }

    public function getDefaultView(): string
    {
        return '@HgabkaPagePart/VideoPagePart/view.html.twig';
    }

    public function getDefaultAdminType(): string
    {
        return VideoPagePartAdminType::class;
    }
}
