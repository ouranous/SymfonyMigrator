<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=UserRepository::class)
 */
class Cache
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string",length=10)
     */
    private $nameService;

    /**
     * @ORM\Column(type="string",length=30)
     */
    private $nameCache;

    /**
     * @ORM\Column(type="datetime")
     */
    private $deletedAt;

    /**
     * @ORM\Column(type="datetime")
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="array")
     */
    private $content;

    /**
     * LogCache constructor.
     * @param $nameService
     * @param $date
     * @param $action
     */
    public function __construct($nameService, $action)
    {
        $this->nameService = $nameService;
        $this->date = new \DateTime();
        $this->action = $action;
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNameService(): ?string
    {
        return $this->nameService;
    }

    public function setNameService(string $nameService): self
    {
        $this->nameService = $nameService;

        return $this;
    }

    public function getNameCache(): ?string
    {
        return $this->nameCache;
    }

    public function setNameCache(string $nameCache): self
    {
        $this->nameCache = $nameCache;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeInterface
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(\DateTimeInterface $deletedAt): self
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getContent(): ?array
    {
        return $this->content;
    }

    public function setContent(array $content): self
    {
        $this->content = $content;

        return $this;
    }


}
