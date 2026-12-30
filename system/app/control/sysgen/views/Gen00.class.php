<?php
/**
 * @codeCoverageIgnore
 */
class Gen00 extends TPage
{
    protected $form; //Registration form Adianti');
    protected $frm;  //Registration component FormDin 5');
    protected $adianti_target_container;
    protected $html;

    // trait com onReload, onSearch, onDelete...
    use Adianti\Base\AdiantiStandardListTrait;

    /**
     * Constructor method
     */
    public function __construct()
    {
        parent::__construct();
        
        try
        {
            TSession::clear();
            
            // create the HTML Renderer
            $this->html = new THtmlRenderer('app/resources/sysgen-gen00.html');
            $this->html->enableSection('main');
            
            TPage::include_css('app/resources/sysgen.css');

            $pagestep = GenStepHelper::getStepPage(GenStepHelper::STEP00);
            
            //$frm = new TFormDin($this,Message::GEN00_TITLE,null,null,'fomdin',null,null,null,false);
            $frm = new TFormDin($this,Message::GEN00_TITLE);

            $frm->addGroupField('gpxTpSystem', Message::GPX_TYPE_SYSTEM);
                //$frm->addHtmlField('info', null, 'ajuda/info_gen00_tpsys_pt-br.php')->setClass('htmlInfo', true);
                $listTpSystem = TGeneratorHelper::getListTypeSystem();
                $frm->addRadioField(TableInfo::TP_SYSTEM, Message::FIELD_TP_SYSTEM, true, $listTpSystem, null, true, TGeneratorHelper::TP_SYSTEM_FORM, 3, null, null, null, false);

                $listTheme = TGeneratorHelper::getListTheme();
                $frm->addSelectField(TableInfo::TP_SYSTEM_THEME, 'Escolha o tema do sistema:', true, $listTheme,null,null,TGeneratorHelper::THEME_THEME3V5,null,null,null,null,null,null,null,null,null,false);
                $html = 'Existem outros temas para o Adianti disponíveis em <a href="https://github.com/bjverde/adianti-theme" target="_blank">https://github.com/bjverde/adianti-theme</a>';
                $frm->addHtmlField('theme',$html,null,null); 
            $frm->closeGroup();
        
            //$frm->addGroupField('gpxEasyLabel', Message::GPX_EASYLABEL);
                //$frm->addHtmlField('info', null, 'ajuda/info_gen00_easylabel_pt-br.php')->setClass('htmlInfo', true);
                $listTpSystem = array('Y'=>'Sim','N'=>'Não');
                $frm->addButton('Ajuda sobre EasyLabel',null,['helpEasyLabel','onReload'],null,null,true,false,'fa:life-ring fa-fw #f0db4f');
                $frm->addRadioField('EASYLABEL', Message::FIELD_EASY_LABEL, true, $listTpSystem, false, true, 'Y', 3, null, null, null, false);

                $frm->addButton('Ajuda sobre Grid',null,['helpTipGrid','onReload'],null,null,true,false,'fa:life-ring fa-fw #f0db4f');                
                $listTpGrid = array(TableInfo::TP_GRID_FROM_LIST_AD=>'Adianti Nativo',TableInfo::TP_GRID_FROM_LIST_FD5=>'Formdin5');
                $frm->addRadioField(TableInfo::TP_GRID_FROM_LIST, Message::FIELD_TP_GRID, true, $listTpGrid, false, true, TableInfo::TP_GRID_FROM_LIST_AD, 3, null, null, null, false);

                $listTpPersistence = array(
                    TableInfo::TP_PERSISTENCE_TRECORD => 'Adianti 8 (TRecord)',
                    TableInfo::TP_PERSISTENCE_DAO_VO  => 'FormDin5 + DAO/VO (Legado)'
                );
                $frm->addRadioField(TableInfo::TP_PERSISTENCE, 'Arquitetura de Persistência:', true, $listTpPersistence, false, true, TableInfo::TP_PERSISTENCE_TRECORD, 2, null, null, null, false);

                $listTpFormStyle = array(
                    TableInfo::TP_FORM_STYLE_FORMDIN => 'FormDin (TFormDinLabelField)',
                    TableInfo::TP_FORM_STYLE_ADIANTI => 'Adianti Nativo (TLabel)'
                );
                $frm->addRadioField(TableInfo::TP_FORM_STYLE, 'Estilo dos Campos do Formulário:', true, $listTpFormStyle, false, true, TableInfo::TP_FORM_STYLE_FORMDIN, 2, null, null, null, false);

                $listSimNao = array('Y'=>'Sim','N'=>'Não');
                $frm->addRadioField(TableInfo::GEN_REPORT_TABLES, 'Gerar Relatórios (TTableWriter) também para tabelas comuns:', true, $listSimNao, false, true, 'N', 2, null, null, null, false);
                $frm->addRadioField(TableInfo::GEN_INITIAL_MIGRATION, 'Gerar Migration inicial de schema (V002CreateInitialSchema.php):', true, $listSimNao, false, true, 'Y', 2, null, null, null, false);
                $frm->addRadioField(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'Ativar Auditoria e Logs automaticamente (SystemChangeLogTrait, slog, request_log, log.php e permission.php):', true, $listSimNao, false, true, 'N', 2, null, null, null, false);
            //$frm->closeGroup();

            $frm->addGroupField('gpx3', Message::GEN00_GPX3_TITLE);
                $html = '<h3>Campos:</h3>
                            <ul>
                                <li>Sigla do Sistema: A sigla do sistema é o ID do sistema. Será utiliza para criar a pasta do novo sistema. Por padrão aparecerá no canto superior esquerdo</li>
                                <li>Versão do sistema: É número da versão. É recomendável utilizar <a href="https://semver.org/lang/pt-BR/" target="_blank">o versionamento semântico</a></li>
                                <li>Nome do sistema: É descrição completa do nome do sistema ou o que significa a sigla</li>
                            </ul>';
                $frm->addHtmlField('aviso',$html,null,null);            
                $dbType = TFormDinPdoConnection::getListDBMS();
                $frm->addSelectField('DBMS', 'Escolha o tipo de Banco de Dados:', true, $dbType,null,null,null,null,null,null,null,null,null,null,null,null,false);
                $frm->addTextField('GEN_SYSTEM_ACRONYM','Sigla do Sistema', 50, true);
                $frm->addMaskField('GEN_SYSTEM_VERSION', 'Versão do sistema',true,'9.9.9',null,'0.0.0');
                $frm->addTextField('GEN_SYSTEM_NAME', 'Nome do sistem', 50, true);
            $frm->closeGroup();
            
            // O Adianti permite a Internacionalização - A função _t('string') serve
            //para traduzir termos no sistema. Veja ApplicationTranslator escrevendo
            //primeiro em ingles e depois traduzindo
            $frm->setActionLink(_t('Clear'),'clear',false,'fa:eraser','red');
            $frm->setAction('Continuar','onSave',false,'fa:chevron-circle-right','green');

            
            $this->form = $frm->show();

            // wrap the page content using vertical box
            $vbox = new TVBox;
            $vbox->style = 'width: 100%';
            $vbox->add( $pagestep );
            $vbox->add( $this->html );
            $vbox->add( $this->form );
            parent::add($vbox);
        }
        catch (Exception $e)
        {
            new TMessage('error', $e->getMessage());
        }
    }

    /**
     * shows the page
     */
    function show()
    {
        $this->onReload();
        parent::show();
    }

    /**
     * Load the data into the datagrid
     */
    function onReload()
    {

    }
    
    /**
     * Clear filters
     */
    public function clear()
    {
        $this->clearFilters();
        $this->onReload();
    }

    public function onSave($param)
    {
        try {
            $this->form->validate();
            $data = $this->form->getData();
            $this->form->setData($data);

            $GEN_SYSTEM_ACRONYM = RequestHelper::get(TGeneratorHelper::GEN_SYSTEM_ACRONYM) ;
            TGeneratorHelper::validateFolderName($GEN_SYSTEM_ACRONYM);

            TSession::clear();
            TSession::setValue('DBMS',['TYPE'=>RequestHelper::get('DBMS')]);
            TSession::setValue('GEN_SYSTEM_ACRONYM',$GEN_SYSTEM_ACRONYM);
            TSession::setValue('GEN_SYSTEM_VERSION',RequestHelper::get('GEN_SYSTEM_VERSION'));
            TSession::setValue('GEN_SYSTEM_NAME',RequestHelper::get('GEN_SYSTEM_NAME'));
            TSession::setValue(TableInfo::TP_SYSTEM,RequestHelper::get(TableInfo::TP_SYSTEM));
            TSession::setValue(TableInfo::TP_SYSTEM_THEME,RequestHelper::get(TableInfo::TP_SYSTEM_THEME));
            TSession::setValue(TableInfo::TP_GRID_FROM_LIST,RequestHelper::get(TableInfo::TP_GRID_FROM_LIST));
            TSession::setValue(TableInfo::TP_PERSISTENCE,RequestHelper::get(TableInfo::TP_PERSISTENCE));
            TSession::setValue(TableInfo::TP_FORM_STYLE,RequestHelper::get(TableInfo::TP_FORM_STYLE));
            TSession::setValue(TableInfo::GEN_REPORT_TABLES,RequestHelper::get(TableInfo::GEN_REPORT_TABLES));
            TSession::setValue(TableInfo::GEN_INITIAL_MIGRATION,RequestHelper::get(TableInfo::GEN_INITIAL_MIGRATION));
            TSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS,RequestHelper::get(TableInfo::GEN_ENABLE_AUDIT_LOGS));
            TSession::setValue('EASYLABEL',RequestHelper::get('EASYLABEL'));
            AdiantiCoreApplication::loadPage('Gen01');
        } catch (Exception $e) {
            $text[] = $e->getMessage();
            $text = TFormDinMessage::messageTransform($text);
            new TMessage(TFormDinMessage::TYPE_ERROR, $text);
        }
    }
}