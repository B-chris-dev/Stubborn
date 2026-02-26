<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;


#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[Vich\Uploadable]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: 'products', fileNameProperty: 'image')]
    
    private ?File $imageFile = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private ?string $price = null;

    #[ORM\Column]
    private ?bool $top = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 3, scale: 0)]
    private ?string $stockS = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 3, scale: 0)]
    private ?string $stockXS = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 3, scale: 0)]
    private ?string $stockM = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 3, scale: 0)]
    private ?string $stockL = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 3, scale: 0)]
    private ?string $stockXL = null;

    /**
     * @var Collection<int, OrderDetails>
     */
    #[ORM\OneToMany(targetEntity: OrderDetails::class, mappedBy: 'product')]
    private Collection $orderDetails;

    public function __construct()
    {
        $this->orderDetails = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

        public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

        public function setImageFile(?file $image=null): static
    {
        $this->imageFile = $image;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function isTop(): ?bool
    {
        return $this->top;
    }

    public function setTop(bool $top): static
    {
        $this->top = $top;

        return $this;
    }

    public function getStockS(): ?string
    {
        return $this->stockS;
    }

    public function setStockS(string $stockS): static
    {
        $this->stockS = $stockS;

        return $this;
    }

    public function getStockXS(): ?string
    {
        return $this->stockXS;
    }

    public function setStockXS(string $stockXS): static
    {
        $this->stockXS = $stockXS;

        return $this;
    }

    public function getStockM(): ?string
    {
        return $this->stockM;
    }

    public function setStockM(string $stockM): static
    {
        $this->stockM = $stockM;

        return $this;
    }

    public function getStockL(): ?string
    {
        return $this->stockL;
    }

    public function setStockL(string $stockL): static
    {
        $this->stockL = $stockL;

        return $this;
    }

    public function getStockXL(): ?string
    {
        return $this->stockXL;
    }

    public function setStockXL(string $stockXL): static
    {
        $this->stockXL = $stockXL;

        return $this;
    }

  
    public function decreaseStock(string $size, int $quantity): void
    {
        $current = 0;
        switch (strtolower($size)) {
            case 'xs':
                $current = (int) $this->stockXS;
                $this->stockXS = (string) max(0, $current - $quantity);
                break;
            case 's':
                $current = (int) $this->stockS;
                $this->stockS = (string) max(0, $current - $quantity);
                break;
            case 'm':
                $current = (int) $this->stockM;
                $this->stockM = (string) max(0, $current - $quantity);
                break;
            case 'l':
                $current = (int) $this->stockL;
                $this->stockL = (string) max(0, $current - $quantity);
                break;
            case 'xl':
                $current = (int) $this->stockXL;
                $this->stockXL = (string) max(0, $current - $quantity);
                break;
            default:
               
                break;
        }
    }

    /**
     * @return Collection<int, OrderDetails>
     */
    public function getOrderDetails(): Collection
    {
        return $this->orderDetails;
    }

    public function addOrderDetail(OrderDetails $orderDetail): static
    {
        if (!$this->orderDetails->contains($orderDetail)) {
            $this->orderDetails->add($orderDetail);
            $orderDetail->setProduct($this);
        }

        return $this;
    }

    public function removeOrderDetail(OrderDetails $orderDetail): static
    {
        if ($this->orderDetails->removeElement($orderDetail)) {
            // set the owning side to null (unless already changed)
            if ($orderDetail->getProduct() === $this) {
                $orderDetail->setProduct(null);
            }
        }

        return $this;
    }
}
