<?php

namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;

#[ODM\Document(collection: 'activityLog')]
class ActivityLog
{
    #[ODM\Id]
    private ?string $id = null;

    #[ODM\Field(type: 'string')]            // ← ① 足した
    private string $type;                   // ← ① 足した

    #[ODM\Field(type: 'int')]
    private int $userId;

    #[ODM\Field(type: 'date')]
    private \DateTimeInterface $occurredAt;

    #[ODM\Field(type: 'hash')]
    private array $details = [];            // ← ② 1行に直した

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getType(): string       
    {
        return $this->type;
    }

    public function setType(string $type): static   
    {
        $this->type = $type;
        return $this;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): static
    {
        $this->userId = $userId;
        return $this;
    }

    public function getOccurredAt(): \DateTimeInterface         
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(\DateTimeInterface $occurredAt): static   
    {
        $this->occurredAt = $occurredAt;
        return $this;
    }

    public function getDetails(): array     
    {
        return $this->details;
    }

    public function setDetails(array $details): static
    {
        $this->details = $details;
        return $this;
    }
}