<?php
/**
 * Order Cleanup Tool – free PrestaShop module (PS 1.7.8, 8, 9).
 * Delete orders safely by date range and status from a dedicated admin page, with a dry-run preview.
 *
 * NOTICE OF LICENSE
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0)
 * that is bundled with this package in the file LICENSE.md.
 * It is also available at https://opensource.org/licenses/AFL-3.0
 *
 * @author    ModuleShops.com <info@moduleshops.com>
 * @copyright ModuleShops.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/ModuleShopsPromo.php';

class OrderCleanupTool extends Module
{
    public function __construct()
    {
        $this->name = 'ordercleanuptool';
        $this->tab = 'administration';
        $this->version = '1.1.0';
        $this->author = 'ModuleShops.com';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Order Cleanup Tool');
        $this->description = $this->l('Delete orders safely by criteria (date range/status) from a dedicated admin page with a dry-run preview (PS 1.7.8 – 9).');
        $this->ps_versions_compliancy = ['min' => '1.7.8.0', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        return parent::install() && $this->installTab();
    }

    public function uninstall()
    {
        return $this->uninstallTab() && parent::uninstall();
    }

    private function installTab()
    {
        // Create a dedicated tab under Orders
        $idParent = (int)Tab::getIdFromClassName('AdminParentOrders');
        if ($idParent <= 0) {
            // Fallback: under SELL > Orders may differ, but this parent exists in PS 8.x.
            $idParent = (int)Tab::getIdFromClassName('AdminSell');
        }

        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminOrderCleanupTool';
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int)$lang['id_lang']] = 'Order Cleanup Tool';
        }
        $tab->id_parent = $idParent;
        $tab->module = $this->name;

        return (bool)$tab->add();
    }

    private function uninstallTab()
    {
        $idTab = (int)Tab::getIdFromClassName('AdminOrderCleanupTool');
        if ($idTab) {
            $tab = new Tab($idTab);
            return (bool)$tab->delete();
        }
        return true;
    }

    public function getContent()
    {
        // Redirect to controller page for a single stable UI surface.
        $token = Tools::getAdminTokenLite('AdminOrderCleanupTool');
        $link = $this->context->link->getAdminLink('AdminOrderCleanupTool', true, [], ['token' => $token]);
        Tools::redirectAdmin($link);
        return '';
    }
}
