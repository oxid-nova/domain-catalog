<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Support;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\Catalog\CatalogModule;
use OxidNova\KernelContracts\Api\ApiOperation;
use OxidNova\KernelContracts\Api\ApiRequest;
use OxidNova\KernelContracts\Api\ApiResult;
use RuntimeException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The operations of the module, called as the kernel calls them: the adapter is a service of the container
 * that the module filled, and the connection is the service that the runtime gives.
 */
final readonly class CatalogApi
{
    private function __construct(private ContainerBuilder $container, private CatalogModule $module)
    {
    }

    public static function on(Connection $connection): self
    {
        $module = new CatalogModule();
        $container = new ContainerBuilder();
        $container->register(Connection::class, Connection::class)->setSynthetic(true);
        $module->registerServices($container);
        foreach ($module->apiOperations() as $service) {
            $container->getDefinition($service)->setPublic(true);
        }
        $container->compile();
        $container->set(Connection::class, $connection);

        return new self($container, $module);
    }

    /**
     * @param array<string, string> $query
     * @param array<string, string> $path
     */
    public function call(string $operation, array $query = [], array $path = []): ApiResult
    {
        $adapter = $this->container->get($this->module->apiOperations()[$operation]);
        if (!$adapter instanceof ApiOperation) {
            throw new RuntimeException('The module has no adapter for ' . $operation);
        }

        return $adapter->handle(new ApiRequest($path, $query));
    }

    /**
     * @param array<string, string> $query
     */
    public function page(string $operation, array $query = []): Page
    {
        return Page::of($this->call($operation, $query));
    }
}
