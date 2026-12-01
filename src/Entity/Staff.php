<?php

namespace App\Entity;

use App\Repository\StaffRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: StaffRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Staff
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['staffs', 'staff'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    #[Groups(['staffs', 'staff'])]
    private ?string $name = null;

    #[ORM\Column(type: 'boolean')]
    #[Groups(['staffs', 'staff'])]
    private ?bool $isAvailable = true;

    #[ORM\Column(type: 'string', length: 50)]
    #[Groups(['staffs', 'staff'])]
    private ?string $role = "Livreur";

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['staffs', 'staff'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\OneToMany(targetEntity: Order::class, mappedBy: 'staff', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['staffs', 'staff'])]
    public Collection $orders;

    #[ORM\OneToMany(targetEntity: SlotHold::class, mappedBy: 'staff', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['staffs', 'staff'])]
    private Collection $slotHolds;

    #[ORM\OneToMany(targetEntity: Picture::class, mappedBy: 'staff', cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['staffs', 'staff'])]
    private Collection $pictures;

    #[ORM\PrePersist]
    public function prePersist()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __construct()
    {
        $this->orders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getIsAvailable(): ?bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): self
    {
        $this->isAvailable = $isAvailable;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function addOrder(Order $order): self
    {
        if (!$this->orders->contains($order)) {
            $this->orders[] = $order;
            $order->setStaff($this); // tu mets ton livreur dans ta commande, poto
        }
        return $this;
    }

    public function removeOrder(Order $order): self
    {
        if ($this->orders->removeElement($order)) {
            if ($order->getStaff() === $this) {
                $order->setStaff(null); // tu enlèves ton livreur de ta commande, poto
            }
        }
        return $this;
    }

    public function getSlotHolds(): Collection
    {
        return $this->slotHolds;
    }

    public function removeSlotHold(SlotHold $slotHold): self
    {
        if ($this->slotHolds->removeElement($slotHold)) {
            if ($slotHold->getStaff() === $this) {
                $slotHold->setStaff(null); // tu enlèves ton livreur de ton hold, poto
            }
        }
        return $this; // il manque ton return, poto, sinon ça retourne rien
    }

    public function addSlotHold(SlotHold $slotHold): self
    {
        if (!$this->slotHolds->contains($slotHold)) {
            $this->slotHolds[] = $slotHold;
            // il manque ça, poto
            $slotHold->setStaff($this);
        }
        return $this;
    }

    public function getPictures(): Collection
    {
        return $this->pictures;
    }

    public function addPicture(Picture $picture): self
    {
        if (!$this->pictures->contains($picture)) {
            $this->pictures[] = $picture;
            $picture->setStaff($this);
        }
        return $this;
    }

    public function removePicture(Picture $picture): self
    {
        if ($this->pictures->removeElement($picture)) {
            if ($picture->getStaff() === $this) {
                $picture->setStaff(null);
            }
        }
        return $this;
    }
}
