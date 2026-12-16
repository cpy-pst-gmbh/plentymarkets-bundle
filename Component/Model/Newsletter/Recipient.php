<?php

namespace PM\PlentyMarketsBundle\Component\Model\Newsletter;

/**
 * Recipient of a newsletter folder in plentymarkets (newsletters/recipients). Dates stay strings,
 * as plenty sends them, with zeros where none is set.
 */
class Recipient
{
    /** @var int|null The ID of the recipient */
    private ?int $id = null;

    /** @var int|null The newsletter folder */
    private ?int $folderId = null;

    /** @var int|null The contact, 0 if the recipient has none */
    private ?int $contactId = null;

    /** @var string|null */
    private ?string $firstName = null;

    /** @var string|null */
    private ?string $lastName = null;

    /** @var string|null */
    private ?string $email = null;

    /** @var string|null */
    private ?string $gender = null;

    /** @var string|null As plenty sends it, "0000-00-00" when not given */
    private ?string $birthday = null;

    /** @var string|null When the recipient signed up, "Y-m-d H:i:s" */
    private ?string $timestamp = null;

    /** @var string|null */
    private ?string $templateLang = null;

    /** @var string|null Double opt-in confirmation, "0000-00-00 00:00:00" while unconfirmed */
    private ?string $confirmedTimestamp = null;

    /** @var string|null */
    private ?string $confirmationURL = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getFolderId(): ?int
    {
        return $this->folderId;
    }

    public function setFolderId(?int $folderId): self
    {
        $this->folderId = $folderId;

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

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): self
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): self
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function setGender(?string $gender): self
    {
        $this->gender = $gender;

        return $this;
    }

    public function getBirthday(): ?string
    {
        return $this->birthday;
    }

    public function setBirthday(?string $birthday): self
    {
        $this->birthday = $birthday;

        return $this;
    }

    public function getTimestamp(): ?string
    {
        return $this->timestamp;
    }

    public function setTimestamp(?string $timestamp): self
    {
        $this->timestamp = $timestamp;

        return $this;
    }

    public function getTemplateLang(): ?string
    {
        return $this->templateLang;
    }

    public function setTemplateLang(?string $templateLang): self
    {
        $this->templateLang = $templateLang;

        return $this;
    }

    public function getConfirmedTimestamp(): ?string
    {
        return $this->confirmedTimestamp;
    }

    public function setConfirmedTimestamp(?string $confirmedTimestamp): self
    {
        $this->confirmedTimestamp = $confirmedTimestamp;

        return $this;
    }

    public function getConfirmationURL(): ?string
    {
        return $this->confirmationURL;
    }

    public function setConfirmationURL(?string $confirmationURL): self
    {
        $this->confirmationURL = $confirmationURL;

        return $this;
    }
}
