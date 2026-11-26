<?php

/**
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * https://www.d3data.de
 *
 * @copyright (C) D3 Data Development (Inh. Thomas Dartsch)
 * @author    D3 Data Development - Daniel Seifert <info@shopmodule.com>
 * @link      https://www.oxidmodule.com
 */

namespace D3\PdfDocuments\Tests\Unit\Application\Controller;

use D3\PdfDocuments\Application\Controller\orderOverviewPdfGenerator;
use D3\PdfDocuments\Application\Model\Documents\invoicePdf;
use D3\PdfDocuments\Application\Model\Exceptions\noPdfHandlerFoundException;
use D3\PdfDocuments\Application\Model\Interfaces\pdfdocumentsOrderInterface;
use D3\PdfDocuments\Application\Model\Registries\registryOrderoverview;
use D3\PdfDocuments\Application\Model\Registries\registryOrderoverviewInterface;
use D3\TestingTools\Development\CanAccessRestricted;
use Generator;
use OxidEsales\Eshop\Application\Model\Order;
use OxidEsales\EshopCommunity\Internal\Container\ContainerFactory;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Facade\ModuleSettingService;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Facade\ModuleSettingServiceInterface;
use PHPUnit\Framework\TestCase;
use ReflectionException;

class orderOverviewPdfGeneratorTest extends TestCase
{
    use CanAccessRestricted;

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Controller\orderOverviewPdfGenerator::generatePdf
     * @throws ReflectionException
     * @dataProvider generatePdfDevelopmentModeDataProvider
     */
    public function testGeneratePdf(bool $settingValue, string $requestValue, bool $expectedDevMode): void
    {
        $document = $this->getMockBuilder(invoicePdf::class)
            ->onlyMethods(['setDevelopmentMode', 'setOrder', 'downloadPdf'])
            ->getMock();
        $document->expects($this->once())->method('setDevelopmentMode')->with($expectedDevMode);
        $document->expects($this->once())->method('setOrder');
        $document->expects($this->once())->method('downloadPdf')->with(0);

        $settingService = $this->getMockBuilder(ModuleSettingService::class)
            ->onlyMethods(['getBoolean'])
            ->disableOriginalConstructor()
            ->getMock();
        $settingService->expects($this->once())->method('getBoolean')->willReturn($settingValue);
        $this->addServiceMocks([ModuleSettingServiceInterface::class => $settingService]);

        $sut = $this->getMockBuilder(orderOverviewPdfGenerator::class)
            ->onlyMethods(['getPdfClass'])
            ->getMock();
        $sut->expects($this->once())->method('getPdfClass')->willReturn($document);
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->getMock();
        $_GET['devmode'] = $requestValue;

        try {
            $sut->generatePdf($order);
        } finally {
            ContainerFactory::resetContainer();
        }
    }

    public static function generatePdfDevelopmentModeDataProvider(): Generator
    {
        yield 'setting disabled and request disabled' => [false, '0', false];
        yield 'setting disabled and request enabled' => [false, '1', false];
        yield 'setting enabled and request disabled' => [true, '0', false];
        yield 'setting enabled and request enabled' => [true, '1', true];
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Controller\orderOverviewPdfGenerator::getPdfClass
     * @throws ReflectionException
     * @dataProvider getPdfClassDataProvider
     */
    public function testGetPdfClass(array $generatorList, string $request, bool $expectException): void
    {
        $_GET['pdftype']    = $request;

        $orderOverviewRegistry = $this->getMockBuilder(registryOrderoverview::class)
            ->onlyMethods(['getList'])
            ->getMock();
        $orderOverviewRegistry->method('getList')->willReturn($generatorList);

        $this->addServiceMocks([
            registryOrderoverviewInterface::class => $orderOverviewRegistry,
        ]);

        $sut = oxNew(orderOverviewPdfGenerator::class);

        if ($expectException) {
            $this->expectException(noPdfHandlerFoundException::class);
        }

        $this->assertInstanceOf(pdfdocumentsOrderInterface::class, $sut->getPdfClass());
    }

    public static function getPdfClassDataProvider(): Generator
    {
        yield 'no generator set' => [[], 'foo', true];
        yield 'unknown generator set' => [[new invoicePdf()], 'foo', true];
        yield 'valid generator set' => [[new invoicePdf()], 'invoice', false];
    }
}
