<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateReportTest extends TestCase
{
    public function testShowGeneratesMultiFormatTTableWriterReport()
    {
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $cols = [
            'COLUMN_NAME'  => ['id', 'nm_cliente', 'vl_total', 'created_at'],
            'DATA_TYPE'    => ['int', 'varchar', 'decimal', 'datetime'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
            ],
        ];

        $gen = new TCreateReport('reports', 'view_vendas', $cols);
        $this->assertSame('ViewVendasReport.php', $gen->getFileName());

        $output = $gen->show(false);
        $this->assertStringContainsString('class ViewVendasReport extends TPage', $output);
        $this->assertStringContainsString('new TTableWriterPDF($widths, \'P\', \'A4\')', $output);
        $this->assertStringContainsString('new TTableWriterHTML($widths)', $output);
        $this->assertStringContainsString('new TTableWriterXLS($widths)', $output);
        $this->assertStringContainsString('new TTableWriterRTF($widths, \'P\', \'A4\')', $output);
        $this->assertStringContainsString('TTransaction::openFake(self::$database);', $output);
        $this->assertStringContainsString('$tr->setHeaderCallback(', $output);
        $this->assertStringContainsString('$tr->setFooterCallback(', $output);
        $this->assertStringContainsString('parent::openFile($file);', $output);
        $this->assertStringNotContainsString('?>', $output);
    }
}
