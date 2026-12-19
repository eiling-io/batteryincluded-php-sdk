<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Pdp;

/**
 * Request of a product detail page: the document plus the optional blocks `variants` and `recommendations`.
 */
class PdpStruct
{
    public const INCLUDE_VARIANTS = 'variants';

    public const INCLUDE_RECOMMENDATIONS = 'recommendations';

    protected array $filters = [];

    protected array $variables = [];

    protected ?string $locale = null;

    protected ?string $availability = null;

    /**
     * @var string[]|null
     */
    protected ?array $include = null;

    /**
     * @param string $identifier identifier of the document as passed to the DTO, e.g. `1002`
     * @param string $type       type of the document, the id sent to the api is `<TYPE>-<identifier>`
     */
    public function __construct(protected string $identifier, protected string $type = 'PRODUCT')
    {
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Id of the document in the collection, e.g. `PRODUCT-1002`.
     */
    public function getDocumentId(): string
    {
        return mb_strtoupper($this->type) . '-' . $this->identifier;
    }

    /**
     * @return string[]|null
     */
    public function getInclude(): ?array
    {
        return $this->include;
    }

    /**
     * Optional blocks of the response. `null` returns all of them, `[]` only the document and the ai texts.
     * The recommendations take most of the response time, load them with a second request for a fast first render.
     *
     * @param string[]|null $include
     */
    public function setInclude(?array $include): static
    {
        $this->include = $include === null ? null : array_values(array_unique($include));

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Locale of the translated fields, e.g. `de_DE`, sent as `v[locale]`. Without it the api returns the
     * translations of all locales.
     */
    public function setLocale(?string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getAvailability(): ?string
    {
        return $this->availability;
    }

    /**
     * Scope of `_PRODUCT_availability` (e.g. country or sales channel), sent as `v[availability]`.
     * Without it the gateway uses the default of the collection variable.
     */
    public function setAvailability(?string $availability): static
    {
        $this->availability = $availability;

        return $this;
    }

    public function addVariable(string $name, string $value): static
    {
        $this->variables[$name] = $value;

        return $this;
    }

    public function getVariables(): array
    {
        return $this->variables;
    }

    /**
     * Filters like in browse. They apply to the variants as well, e.g. only the variants of the own store.
     */
    public function addFilter(string $key, string $value): static
    {
        $this->filters[$key][] = $value;

        return $this;
    }

    public function addFilters(array $filters): static
    {
        foreach ($filters as $key => $values) {
            foreach ($values as $arrayKey => $value) {
                $this->filters[$key][$arrayKey] = $value;
            }
        }

        return $this;
    }

    public function getFilters(): array
    {
        return $this->filters;
    }
}
