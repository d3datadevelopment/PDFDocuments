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

namespace D3\PdfDocuments\Tests\Unit\Application\Model\AbstractClasses;

use D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric as pdfdocumentsGenericSut;
use D3\TestingTools\Development\CanAccessRestricted;
use OxidEsales\Eshop\Application\Model\Shop;
use OxidEsales\Eshop\Core\Config;
use OxidEsales\Eshop\Core\Language;
use OxidEsales\Eshop\Core\Registry;
use Generator;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use ReflectionMethod;
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\MyPdf;

abstract class pdfDocumentsGeneric extends TestCase
{
    use CanAccessRestricted;
    protected string $sutClassName;

    /**
     * @test
     * @throws ReflectionException
     * @covers \D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric::setDevelopmentMode
     */
    public function testSetDevelopmentMode(): void
    {
        $sut = oxNew($this->sutClassName);

        $this->assertFalse($this->getValue($sut, 'devMode'));

        $this->callMethod(
            $sut,
            'setDevelopmentMode',
            [true]
        );

        $this->assertTrue($this->getValue($sut, 'devMode'));

        $this->callMethod(
            $sut,
            'setDevelopmentMode',
            [false]
        );

        $this->assertFalse($this->getValue($sut, 'devMode'));
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::setCreator @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::getCreator */
    public function testCreatorIsOptionalAndCanBeSet(): void
    {
        $sut = oxNew($this->sutClassName);

        $this->assertSame('D³ PDF Documents for OXID eShop', $this->callMethod($sut, 'getCreator'));
        $sut->setCreator('Test creator');
        $this->assertSame('D³ PDF Documents for OXID eShop + Test creator', $this->callMethod($sut, 'getCreator'));
    }

    /** @test @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::setKeywords @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::addKeyword @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::getKeywords @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::setSubject @covers \\D3\\PdfDocuments\\Application\\Model\\AbstractClasses\\pdfdocumentsGeneric::getSubject */
    public function testPdfMetadataSetters(): void
    {
        $sut = oxNew($this->sutClassName);

        $sut->setKeywords('first');
        $sut->addKeyword('second');
        $this->assertSame('first,second', $this->callMethod($sut, 'getKeywords'));

        $sut->setKeywords(null);
        $sut->addKeyword('only');
        $this->assertSame('only', $this->callMethod($sut, 'getKeywords'));

        $sut->setSubject('subject');
        $this->assertSame('subject', $this->callMethod($sut, 'getSubject'));
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric::setAdminContext
     * @throws ReflectionException
     */
    public function testSetAdminContextReturnsAndRestoresPreviousMode(): void
    {
        $sut = oxNew($this->sutClassName);
        $config = Registry::getConfig();
        $originalMode = $config->isAdmin();

        $this->assertSame($originalMode, $this->callMethod($sut, 'setAdminContext', [$originalMode]));

        try {
            $this->assertSame($originalMode, $this->callMethod($sut, 'setAdminContext', [!$originalMode]));
            $this->assertSame(!$originalMode, $config->isAdmin());
        } finally {
            $config->setAdminMode($originalMode);
        }
    }

    /**
     * @test
     * @throws ReflectionException
     * @covers \D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric::genPdf
     */
    public function testGenPdf(): void
    {
        $html = 'htmlFixture';
        $originalConfig = Registry::getConfig();
        $originalLanguage = Registry::getLang();
        $shop = $this->getMockBuilder(Shop::class)
            ->onlyMethods(['getFieldData'])
            ->disableOriginalConstructor()
            ->getMock();
        $shop->method('getFieldData')->with('oxname')->willReturn('Shop name');
        $config = $this->getMockBuilder(Config::class)
            ->onlyMethods(['getConfigParam', 'getActiveShop'])
            ->disableOriginalConstructor()
            ->getMock();
        $config->method('getConfigParam')->with('sShopURL')->willReturn('https://shop.example/');
        $config->method('getActiveShop')->willReturn($shop);
        $language = $this->getMockBuilder(Language::class)
            ->onlyMethods(['translateString'])
            ->disableOriginalConstructor()
            ->getMock();
        $language->method('translateString')->willReturn('PDF title');
        Registry::set(Config::class, $config);
        Registry::set(Language::class, $language);

        $securityServiceType = (new ReflectionMethod(Html2Pdf::class, 'getSecurityService'))
            ->getReturnType()
            ->getName();
        $securityService = $this->getMockBuilder($securityServiceType)
            ->onlyMethods(['checkValidPath'])
            ->addMethods(['addAllowedHost'])
            ->disableOriginalConstructor()
            ->getMock();
        $securityService->expects($this->once())
            ->method('addAllowedHost')
            ->with(parse_url(Registry::getConfig()->getConfigParam('sShopURL'))['host']);

        $html2Pdf = $this->getMockBuilder(Html2Pdf::class)
            ->onlyMethods(['getSecurityService', 'setTestIsImage', 'writeHTML'])
            ->disableOriginalConstructor()
            ->getMock();
        $html2Pdf->method('getSecurityService')->willReturn($securityService);
        $html2Pdf->method('writeHTML')->with($this->identicalTo($html));

        $myPdf = $this->getMockBuilder(MyPdf::class)
            ->onlyMethods(['setAuthor', 'setTitle', 'setCreator', 'setKeywords', 'setSubject'])
            ->disableOriginalConstructor()
            ->getMock();
        $this->setValue($html2Pdf, 'pdf', $myPdf);

        $sut = $this->getMockBuilder($this->sutClassName)
            ->onlyMethods(['getHtml2Pdf', 'getHTMLContent', 'getTitleIdent', 'output'])
            ->getMock();
        $sut->method('getHtml2Pdf')->willReturn($html2Pdf);
        $sut->expects($this->once())->method('getHTMLContent')->with(0)->willReturn($html);
        $sut->method('getTitleIdent')->willReturn('pdf-title-ident');
        $sut->method('output')->with(
            $this->identicalTo($html2Pdf),
            $this->identicalTo('fileNameFixture'),
            $this->identicalTo(pdfdocumentsGenericSut::PDF_DESTINATION_STDOUT),
            $this->identicalTo($html),
        )->willReturn('expectedReturn');

        try {
            $this->assertSame('expectedReturn', $sut->genPdf('fileNameFixture'));
        } finally {
            Registry::set(Config::class, $originalConfig);
            Registry::set(Language::class, $originalLanguage);
        }
    }

    /**
     * @test
     * @throws ReflectionException
     * @covers \D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric::getHtml2Pdf
     */
    public function testGetHtml2Pdf(): void
    {
        $sut = $this->getMockBuilder($this->sutClassName)
            ->onlyMethods(['getPdfProperties'])
            ->getMock();
        $sut->expects($this->once())->method('getPdfProperties');

        $this->assertInstanceOf(
            Html2Pdf::class,
            $this->callMethod(
                $sut,
                'getHtml2Pdf'
            )
        );
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric::outputDev_saveLocal
     * @throws ReflectionException
     */
    public function testOutputDevSaveLocalReportsFileOpenFailure(): void
    {
        $filename = sys_get_temp_dir();
        $myPdf = $this->getMockBuilder(\Spipu\Html2Pdf\MyPdf::class)
            ->onlyMethods(['Error'])
            ->getMock();
        $myPdf->expects($this->once())
            ->method('Error')
            ->with('Unable to create output file: ' . $filename);

        $pdf = oxNew(Html2Pdf::class);
        $this->setValue($pdf, 'pdf', $myPdf);
        $sut = oxNew($this->sutClassName);

        set_error_handler(static fn (int $severity, string $message, string $file, int $line): bool => true, E_WARNING);
        try {
            $this->assertNull($this->callMethod($sut, 'outputDev_saveLocal', [$pdf, $filename, 'htmlFixture']));
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @test
     * @covers \D3\PdfDocuments\Application\Model\AbstractClasses\pdfdocumentsGeneric::getTemplateEngineVars
     * @throws ReflectionException
     */
    public function testGetTemplateEngineVars(): void
    {
        $sut = oxNew($this->sutClassName);

        $vars = $this->callMethod(
            $sut,
            'getTemplateEngineVars',
            [0]
        );

        $this->assertArrayHasKey('config', $vars);
        $this->assertArrayHasKey('oViewConf', $vars);
        $this->assertArrayHasKey('shop', $vars);
        $this->assertArrayHasKey('lang', $vars);
        $this->assertArrayHasKey('document', $vars);
    }

    /**
     * @covers \D3\PdfDocuments\Application\Model\Documents\deliverynotePdf::sanitizeFileName
     * @covers \D3\PdfDocuments\Application\Model\Documents\deliverynotePdf::beautifyFilename
     * @test
     * @throws ReflectionException
     * @dataProvider sanitizeFileNameDataProvider
     */
    public function testSanitizeFileName($filename, $expected): void
    {
        $sut = oxNew($this->sutClassName);

        $this->assertSame(
            $expected,
            $this->callMethod(
                $sut,
                'sanitizeFileName',
                [$filename]
            )
        );
    }

    /**
     * @return Generator
     */
    public function sanitizeFileNameDataProvider(): Generator
    {
        yield 'file system reserved'      => ["ab<>cd\\ef*ghi.ext", 'ab-cd-ef-ghi.ext'];
        yield 'control characters'        => [".abc\x00def\x01ghi.ext", 'abc-def-ghi.ext'];
        yield 'non-printing characters'   => ["..abc\x7Fdef\xA0ghi.ext", 'abc-def-ghi.ext'];
        yield 'URI reserved'              => ['abc#def@&ghi.ext', 'abc-def-ghi.ext'];
        yield 'URL unsafe characters'     => ["abc{def~ghi.ext", 'abc-def-ghi.ext'];
        yield 'umlauts'                   => ["abücdßefÄgh.ext", 'abucdssefagh.ext'];
        yield 'accents'                   => ["abçcdïeféghùijôkl.ext", 'abccdiefeghuijokl.ext'];
        yield 'currency signs'            => ['ab€cd£ef$gh?ij¢kl¥m.ext', 'abeurcd-ef-gh-ij-kl-m.ext'];
        yield 'cyrillic'                  => ['Тестовый текст.ext', 'testovyj-tekst.ext'];
        yield 'arabic'                    => ['نص اختباري.ext', 'ns-akhtbary.ext'];
        yield 'long string'               => [str_repeat("a", 300).".ext", str_repeat('a', 251).'.ext'];
    }

    /**
     * @covers \D3\ModCfg\Application\Model\d3filesystem::beautifyFilename
     * @test
     * @throws ReflectionException
     * @dataProvider beautifyFilenameTestDataProvider
     */
    public function beautifyFilenameTest(string $fileName, string $expected): void
    {
        $sut = oxNew($this->sutClassName);

        $this->assertSame(
            $expected,
            $this->callMethod(
                $sut,
                'beautifyFilename',
                [$fileName]
            )
        );
    }

    /**
     * @return Generator
     */
    public function beautifyFilenameTestDataProvider(): Generator
    {
        yield 'spaces'                => ['file   name.zip', 'file-name.zip'];
        yield 'underscores'           => ['file___name.zip', 'file-name.zip'];
        yield 'dashes'                => ['file---name.zip', 'file-name.zip'];
        yield 'dot separated dashes'  => ['file--.--.-.--name.zip', 'file.name.zip'];
        yield 'dotted'                => [' file...name..zip ', 'file.name.zip'];
        yield 'mixed cases'           => ['fIleNaMe..zIp', 'filename.zip'];
        yield 'trimmed'               => ['.file-name.-', 'file-name'];
        yield 'single underscore'     => ['file_name', 'file_name'];
        yield 'empty'                 => ['', ''];
    }
}
