<?php

namespace Hgabka\PagePartBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Hgabka\PagePartBundle\Form\IntroTextPagePartAdminType;

#[ORM\Entity]
#[ORM\Table(name: 'hg_page_part_intro_text_page_parts')]
class IntroTextPagePart extends AbstractPagePart
{
    #[ORM\Column(name: 'content', type: 'text', nullable: true)]
    protected ?string $content = null;

    public function __toString(): string
    {
        return 'IntroTextPagePart ' . $this->getContent();
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getDefaultView(): string
    {
        return '@HgabkaPagePart/IntroTextPagePart/view.html.twig';
    }

    public function getDefaultAdminType(): string
    {
        return IntroTextPagePartAdminType::class;
    }
}
