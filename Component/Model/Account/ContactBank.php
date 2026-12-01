<?php

namespace PM\PlentyMarketsBundle\Component\Model\Account;

/**
 * Bank account in plentymarkets (accounts/contacts/banks). It belongs to a contact (contactId) or,
 * with orderId, to an order. Direct debit mandate, account number and sort code are not read.
 * Dates stay strings, as plenty sends them.
 */
class ContactBank
{
    public const LAST_UPDATE_BY_CUSTOMER = 'customer';
    public const LAST_UPDATE_BY_BACKEND = 'backend';
    public const LAST_UPDATE_BY_IMPORT = 'import';

    /** @var int|null */
    private ?int $id = null;

    /** @var int|null */
    private ?int $contactId = null;

    /** @var int|null */
    private ?int $orderId = null;

    /** @var string|null */
    private ?string $accountOwner = null;

    /** @var string|null */
    private ?string $bankName = null;

    /** @var string|null */
    private ?string $iban = null;

    /** @var string|null */
    private ?string $bic = null;

    /** @var string|null */
    private ?string $lastUpdateBy = null;

    /** @var string|null */
    private ?string $createdAt = null;

    /** @var string|null */
    private ?string $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getContactId(): ?int
    {
        return $this->contactId;
    }

    public function setContactId(?int $contactId): self
    {
        $this->contactId = $contactId;

        return $this;
    }

    public function getOrderId(): ?int
    {
        return $this->orderId;
    }

    public function setOrderId(?int $orderId): self
    {
        $this->orderId = $orderId;

        return $this;
    }

    public function getAccountOwner(): ?string
    {
        return $this->accountOwner;
    }

    public function setAccountOwner(?string $accountOwner): self
    {
        $this->accountOwner = $accountOwner;

        return $this;
    }

    public function getBankName(): ?string
    {
        return $this->bankName;
    }

    public function setBankName(?string $bankName): self
    {
        $this->bankName = $bankName;

        return $this;
    }

    public function getIban(): ?string
    {
        return $this->iban;
    }

    public function setIban(?string $iban): self
    {
        $this->iban = $iban;

        return $this;
    }

    public function getBic(): ?string
    {
        return $this->bic;
    }

    public function setBic(?string $bic): self
    {
        $this->bic = $bic;

        return $this;
    }

    public function getLastUpdateBy(): ?string
    {
        return $this->lastUpdateBy;
    }

    public function setLastUpdateBy(?string $lastUpdateBy): self
    {
        $this->lastUpdateBy = $lastUpdateBy;

        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?string $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
