<?php

namespace Hgabka\PagePartBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Hgabka\PagePartBundle\Form\ButtonPagePartAdminType;
use InvalidArgumentException;
use Symfony\Component\Validator\Constraints as Assert;

use function in_array;

#[ORM\Entity]
#[ORM\Table(name: 'hg_page_part_button_page_parts')]
class ButtonPagePart extends AbstractPagePart
{
    public const string TYPE_PRIMARY = 'primary';
    public const string TYPE_SECONDARY = 'secondary';
    public const string TYPE_TERTIARY = 'tertiary';
    public const string TYPE_QUATERNARY = 'quaternary';
    public const string TYPE_LINK = 'link';

    public const string SIZE_EXTRA_LARGE = 'xl';
    public const string SIZE_LARGE = 'lg';
    public const string SIZE_DEFAULT = 'default';
    public const string SIZE_SMALL = 'sm';
    public const string SIZE_EXTRA_SMALL = 'xs';

    public const string POSITION_LEFT = 'left';
    public const string POSITION_CENTER = 'center';
    public const string POSITION_RIGHT = 'right';
    public const string POSITION_BLOCK = 'block';

    public const array TYPES = [
        self::TYPE_PRIMARY,
        self::TYPE_SECONDARY,
        self::TYPE_TERTIARY,
        self::TYPE_QUATERNARY,
        self::TYPE_LINK,
    ];

    public const array SIZES = [
        self::SIZE_EXTRA_LARGE,
        self::SIZE_LARGE,
        self::SIZE_DEFAULT,
        self::SIZE_SMALL,
        self::SIZE_EXTRA_SMALL,
    ];

    public const array POSITIONS = [
        self::POSITION_LEFT,
        self::POSITION_CENTER,
        self::POSITION_RIGHT,
        self::POSITION_BLOCK,
    ];

    #[ORM\Column(name: 'link_text', type: 'string', length: 255, nullable: true)]
    #[Assert\NotBlank]
    private ?string $linkText = null;

    #[ORM\Column(name: 'link_url', type: 'string', nullable: true)]
    #[Assert\NotBlank]
    private ?string $linkUrl = null;

    #[ORM\Column(name: 'link_new_window', type: 'boolean', nullable: true)]
    private ?bool $linkNewWindow = false;

    #[ORM\Column(name: 'type', type: 'string', length: 15, nullable: true)]
    private ?string $type = self::TYPE_PRIMARY;

    #[ORM\Column(name: 'size', type: 'string', length: 15, nullable: true)]
    private ?string $size = self::SIZE_DEFAULT;

    #[ORM\Column(name: 'position', type: 'string', length: 15, nullable: true)]
    private ?string $position = self::POSITION_LEFT;

    public function __toString(): string
    {
        return 'ButtonPagePart ' . $this->linkText;
    }

    public function getLinkText(): ?string
    {
        return $this->linkText;
    }

    public function setLinkText(?string $linkText): self
    {
        $this->linkText = $linkText;

        return $this;
    }

    public function getLinkUrl(): ?string
    {
        return $this->linkUrl;
    }

    public function setLinkUrl(?string $linkUrl): self
    {
        $this->linkUrl = $linkUrl;

        return $this;
    }

    public function isLinkNewWindow(): bool
    {
        return (bool) $this->linkNewWindow;
    }

    public function setLinkNewWindow(?bool $linkNewWindow): self
    {
        $this->linkNewWindow = $linkNewWindow;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setType(?string $type): self
    {
        $this->type = $this->checked($type, self::TYPES, 'Type');

        return $this;
    }

    public function getSize(): ?string
    {
        return $this->size;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setSize(?string $size): self
    {
        $this->size = $this->checked($size, self::SIZES, 'Size');

        return $this;
    }

    public function getPosition(): ?string
    {
        return $this->position;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setPosition(?string $position): self
    {
        $this->position = $this->checked($position, self::POSITIONS, 'Position');

        return $this;
    }

    public function getDefaultView(): string
    {
        return '@HgabkaPagePart/ButtonPagePart/view.html.twig';
    }

    public function getDefaultAdminType(): string
    {
        return ButtonPagePartAdminType::class;
    }

    /**
     * @param list<string> $allowed
     *
     * @throws InvalidArgumentException
     */
    private function checked(?string $value, array $allowed, string $what): ?string
    {
        if (null !== $value && !in_array($value, $allowed, true)) {
            throw new InvalidArgumentException(sprintf('%s "%s" not supported', $what, $value));
        }

        return $value;
    }
}
