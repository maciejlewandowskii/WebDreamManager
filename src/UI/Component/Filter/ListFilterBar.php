<?php

declare(strict_types=1);

namespace App\UI\Component\Filter;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Project\Entity\Project;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Listing\ListCriteria;
use BackedEnum;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class ListFilterBar
{
    /** @var array<string, string> */
    public array $filters = [];

    /** @var BackedEnum[] */
    public array $statuses = [];

    /** @var array<string, string> */
    public array $dateFields = [];

    public bool $active = false;

    public string $searchPlaceholder = 'Search…';

    public bool $showCustomer = true;

    public bool $showProject = true;

    public bool $showAmount = true;

    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly ProjectRepositoryInterface $projectRepository,
    ) {
    }

    public function value(string $key): string
    {
        return $this->filters[$key] ?? '';
    }

    /** @return Customer[] */
    public function getCustomers(): array
    {
        return $this->customerRepository->findAll();
    }

    /** @return Project[] */
    public function getProjects(): array
    {
        $customerId = $this->value('customerId');
        $customer = ListCriteria::isUuid($customerId) ? $this->customerRepository->findById($customerId) : null;

        if ($customer !== null) {
            return $this->projectRepository->findByCustomer($customer);
        }

        return $this->projectRepository->findAll('name', 'ASC');
    }
}
