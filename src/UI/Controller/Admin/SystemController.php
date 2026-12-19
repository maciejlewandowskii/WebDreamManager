<?php

declare(strict_types=1);

namespace App\UI\Controller\Admin;

use App\Domain\Invoicing\Application\InvoicingSettings;
use App\Domain\Logging\Application\Data\LogFilter;
use App\Domain\Logging\Repository\LogRepositoryInterface;
use App\Domain\System\Application\Pipeline\TriggerWatchtowerUpdate\TriggerWatchtowerUpdateCommand;
use App\Domain\System\Application\SystemVersionService;
use App\Domain\System\Repository\SystemSettingRepositoryInterface;
use App\Domain\Authorization\Entity\Permission;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Controller\AppController;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[IsGranted(Permission::SystemView->value)]
#[Route('/admin/system', name: 'app_admin_system_')]
final class SystemController extends AppController
{
    /** @var string[] Key suffixes */
    private const array SECRET_SUFFIXES = ['SECRET', 'KEY', 'DSN', 'TOKEN'];

    /** @var array<string, array<string, array{label: string, type: string}>> General settings exposed in the Configuration tab */
    private const array EDITABLE_SETTINGS = [
        'company' => [
            'COMPANY_NAME'    => ['label' => 'Company Name', 'type' => 'text'],
            'COMPANY_ADDRESS' => ['label' => 'Company Address', 'type' => 'text'],
            'COMPANY_POSTAL_CODE'  => ['label' => 'Postal Code', 'type' => 'text'],
            'COMPANY_CITY'         => ['label' => 'City', 'type' => 'text'],
            'COMPANY_COUNTRY'      => ['label' => 'Country Code (ISO)', 'type' => 'text'],
            'COMPANY_NIP'          => ['label' => 'Tax ID (NIP)', 'type' => 'text'],
            'COMPANY_EMAIL'        => ['label' => 'Invoice Contact Email', 'type' => 'text'],
        ],
        'invoicing' => [
            'COMPANY_BANK_ACCOUNT'   => ['label' => 'Bank Account (IBAN)', 'type' => 'text'],
            'COMPANY_BANK_NAME'      => ['label' => 'Bank Name', 'type' => 'text'],
            'COMPANY_BANK_SWIFT'     => ['label' => 'SWIFT / BIC', 'type' => 'text'],
            'INVOICE_PLACE_OF_ISSUE' => ['label' => 'Default Place of Issue', 'type' => 'text'],
            InvoicingSettings::PAYMENT_DAYS     => ['label' => 'Default Payment Term (days)', 'type' => 'text'],
            InvoicingSettings::CURRENCIES       => ['label' => 'Currencies (comma-separated)', 'type' => 'text'],
            InvoicingSettings::DEFAULT_CURRENCY => ['label' => 'Default Currency', 'type' => 'text'],
            InvoicingSettings::UNITS            => ['label' => 'Units (comma-separated, the first is the default)', 'type' => 'text'],
            InvoicingSettings::DEFAULT_VAT_RATE => ['label' => 'Default VAT Rate', 'type' => 'text'],
            InvoicingSettings::DEFAULT_LANGUAGE => ['label' => 'Default Document Language', 'type' => 'text'],
        ],
        'pdf' => [
            'PDF_SHOW_COMPANY_ADDRESS' => ['label' => 'Show company address on PDFs', 'type' => 'boolean'],
        ],
        'issue_tracker' => [
            'ISSUE_TRACKER_SYNC_INTERVAL_MINUTES' => ['label' => 'Issue sync interval (minutes)', 'type' => 'text'],
        ],
    ];

    /**
     * @param iterable<PipelineHandlerInterface> $watchtowerTriggerHandlers
     */
    public function __construct(
        private readonly SystemVersionService $versionService,
        private readonly SystemSettingRepositoryInterface $settings,
        private readonly LogRepositoryInterface $logRepository,
        private readonly ValidatorInterface $validator,
        private readonly TranslatorInterface $translator,
        #[AutowireIterator('app.system.watchtower_trigger')] private readonly iterable $watchtowerTriggerHandlers,
    ) {
    }

    #[Route('', name: 'index')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_admin_system_version');
    }

    #[Route('/version', name: 'version')]
    public function version(): Response
    {
        return $this->render('views/admin/system/index.html.twig', [
            'section'            => 'version',
            'current_version'    => $this->versionService->getCurrentVersion(),
            'latest_version'     => $this->versionService->getLatestVersion(),
            'update_available'   => $this->versionService->isUpdateAvailable(),
            'auto_update'        => $this->settings->get('SYS_AUTO_UPDATE', '0') === '1',
            'github_repo'        => $this->settings->get('SYS_GITHUB_REPO', ''),
            'watchtower_enabled' => $this->settings->get('INTEGRATION_WATCHTOWER_ENABLED', '0') === '1',
        ]);
    }

    #[IsGranted(Permission::SystemManage->value)]
    #[Route('/version/check', name: 'version_check', methods: ['POST'])]
    public function checkUpdate(): Response
    {
        $this->versionService->invalidateCache();

        $this->addFlash(
            $this->versionService->isUpdateAvailable() ? 'success' : 'info',
            $this->versionService->isUpdateAvailable()
                ? 'A new version is available: ' . $this->versionService->getLatestVersion()
                : 'You are running the latest version.',
        );

        return $this->redirectToRoute('app_admin_system_version');
    }

    #[IsGranted(Permission::SystemManage->value)]
    #[Route('/version/auto-update', name: 'version_auto_update', methods: ['POST'])]
    public function saveAutoUpdate(Request $request): Response
    {
        $enabled    = $request->request->getBoolean('auto_update');
        $githubRepo = trim($request->request->getString('github_repo'));

        $this->settings->set('SYS_AUTO_UPDATE', $enabled ? '1' : '0');
        $this->settings->set('SYS_GITHUB_REPO', $githubRepo !== '' ? $githubRepo : null);

        $this->addFlash('success', 'Auto-update settings saved.');

        return $this->redirectToRoute('app_admin_system_version');
    }

    #[IsGranted(Permission::SystemManage->value)]
    #[Route('/version/watchtower-trigger', name: 'version_watchtower_trigger', methods: ['POST'])]
    public function triggerWatchtowerUpdate(): Response
    {
        $url   = $this->settings->get('WATCHTOWER_URL') ?? '';
        $token = $this->settings->get('WATCHTOWER_TOKEN') ?? '';

        if ($url === '') {
            $this->addFlash('error', 'Watchtower URL is not configured.');

            return $this->redirectToRoute('app_admin_system_version');
        }

        $command = new TriggerWatchtowerUpdateCommand($url, $token);
        new PipelineProcessor($this->watchtowerTriggerHandlers)->run($command);

        $this->addFlash(
            $command->triggered ? 'success' : 'error',
            $command->triggered
                ? 'Watchtower update check triggered successfully.'
                : 'Failed to reach Watchtower. Check the URL and token.',
        );

        return $this->redirectToRoute('app_admin_system_version');
    }

    #[Route('/settings', name: 'settings', methods: ['GET'])]
    public function settings(): Response
    {
        $current = [];
        foreach (self::EDITABLE_SETTINGS as $group => $keys) {
            foreach ($keys as $key => $meta) {
                $isSecret = $this->isSecretKey($key);
                $stored   = $this->settings->get($key) ?? $_ENV[$key] ?? InvoicingSettings::DEFAULTS[$key] ?? '';
                $current[$group][$key] = [
                    'label'    => $meta['label'],
                    'type'     => $meta['type'],
                    'secret'   => $isSecret,
                    'hasValue' => $stored !== '',
                    'value'    => $isSecret ? '' : $stored,
                    'choices'  => InvoicingSettings::choices($key),
                ];
            }
        }

        return $this->render('views/admin/system/index.html.twig', [
            'section'      => 'settings',
            'groups'       => $current,
            'group_labels' => [
                'company'       => 'Company',
                'invoicing'     => 'Invoicing',
                'pdf'           => 'PDF',
                'issue_tracker' => 'Issue Trackers',
            ],
        ]);
    }

    #[IsGranted(Permission::SystemManage->value)]
    #[Route('/settings', name: 'settings_save', methods: ['POST'])]
    public function settingsSave(Request $request): Response
    {
        $posted = $request->request->all('settings');

        foreach (self::EDITABLE_SETTINGS as $keys) {
            foreach ($keys as $key => $meta) {
                if ($meta['type'] === 'boolean') {
                    $this->settings->set($key, array_key_exists($key, $posted) ? '1' : '0');
                    continue;
                }
                if (!array_key_exists($key, $posted)) {
                    continue;
                }
                $value = is_string($posted[$key]) ? trim($posted[$key]) : '';
                if ($value === '' && $this->isSecretKey($key)) {
                    continue;
                }
                $violations = $value !== '' ? iterator_to_array($this->validator->validate($value, InvoicingSettings::constraints($key))) : [];
                if ($violations !== []) {
                    $this->addFlash('error', sprintf('%s: %s', $this->translator->trans($meta['label']), reset($violations)->getMessage()));
                    continue;
                }
                $this->settings->set($key, $value !== '' ? $value : null);
            }
        }

        $this->addFlash('success', 'Settings saved. Some changes may require a service restart to take effect.');

        return $this->redirectToRoute('app_admin_system_settings');
    }

    #[Route('/maintenance', name: 'maintenance')]
    public function maintenance(): Response
    {
        return $this->render('views/admin/system/index.html.twig', [
            'section'   => 'maintenance',
            'log_count' => $this->logRepository->countByFilter(new LogFilter()),
        ]);
    }

    private function isSecretKey(string $key): bool
    {
        return array_any(self::SECRET_SUFFIXES, static fn(string $suffix) => str_ends_with($key, $suffix));
    }
}
