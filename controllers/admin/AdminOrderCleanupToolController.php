<?php
/**
 * Admin controller for Order Cleanup Tool (PS 1.7.8, 8, 9).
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

require_once dirname(__FILE__, 3) . '/classes/ModuleShopsPromo.php';

class AdminOrderCleanupToolController extends ModuleAdminController
{
    /**
     * Translation helper. AdminController::l() was removed in PrestaShop 9; this keeps
     * the module working on PrestaShop 1.7, 8 and 9.
     */
    public function l($string, $class = null, $addslashes = false, $htmlentities = true)
    {
        $str = $string;
        if (isset($this->module) && is_object($this->module) && method_exists($this->module, 'l')) {
            $str = $this->module->l($string, Tools::strtolower(preg_replace('/Controller$/', '', get_class($this))));
        }
        return $addslashes ? addslashes($str) : $str;
    }

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'orders';
        $this->className = 'Order';
        $this->lang = false;

        parent::__construct();
    }

    public function initContent()
    {
        parent::initContent();

        $result = null;
        $errors = [];

        if (Tools::isSubmit('submitOrderCleanup')) {
            try {
                $dryRun = (bool)Tools::getValue('dry_run', 1);
                $dateFrom = trim((string)Tools::getValue('date_from', ''));
                $dateTo = trim((string)Tools::getValue('date_to', ''));
                $states = Tools::getValue('states', []);
                if (!is_array($states)) {
                    $states = [];
                }
                $states = array_values(array_filter(array_map('intval', $states)));

                // Validate dates (allow empty)
                $dateFromSql = '';
                $dateToSql = '';
                if ($dateFrom !== '') {
                    if (!Validate::isDate($dateFrom)) {
                        $errors[] = $this->l('Invalid "Date from". Use YYYY-MM-DD.');
                    } else {
                        $dateFromSql = pSQL($dateFrom . ' 00:00:00');
                    }
                }
                if ($dateTo !== '') {
                    if (!Validate::isDate($dateTo)) {
                        $errors[] = $this->l('Invalid "Date to". Use YYYY-MM-DD.');
                    } else {
                        $dateToSql = pSQL($dateTo . ' 23:59:59');
                    }
                }

                if (empty($errors)) {
                    $ids = $this->findOrderIds($dateFromSql, $dateToSql, $states);

                    if ($dryRun) {
                        $result = [
                            'mode' => 'dry',
                            'count' => count($ids),
                            'deleted' => 0,
                            'failed' => 0,
                            'ids_preview' => array_slice($ids, 0, 20),
                        ];
                    } else {
                        // Safety cap to avoid accidental mass deletion
                        $cap = 2000;
                        if (count($ids) > $cap) {
                            $errors[] = sprintf($this->l('Safety limit: %d orders matched. Narrow your filters and try again.'), $cap);
                        } else {
                            $deleted = 0;
                            $failed = 0;

                            foreach ($ids as $idOrder) {
                                try {
                                    $order = new Order((int)$idOrder);
                                    if (Validate::isLoadedObject($order)) {
                                        if ($order->delete()) {
                                            $deleted++;
                                        } else {
                                            $failed++;
                                        }
                                    } else {
                                        $failed++;
                                    }
                                } catch (Exception $e) {
                                    $failed++;
                                }
                            }

                            $result = [
                                'mode' => 'delete',
                                'count' => count($ids),
                                'deleted' => $deleted,
                                'failed' => $failed,
                            ];
                        }
                    }
                }
            } catch (Exception $e) {
                $errors[] = $this->l('Unexpected error: ') . $e->getMessage();
            }
        }

        $this->context->smarty->assign([
            'module_name' => 'ordercleanuptool',
            'date_from' => Tools::getValue('date_from', ''),
            'date_to' => Tools::getValue('date_to', ''),
            'selected_states' => Tools::getValue('states', []),
            'states' => $this->getOrderStates(),
            'dry_run' => (int)Tools::getValue('dry_run', 1),
            'result' => $result,
            'errors' => $errors,
            'token' => Tools::getAdminTokenLite('AdminOrderCleanupTool'),
            'currentIndex' => self::$currentIndex,
            'ms_promo' => ModuleShopsPromo::render('ordercleanuptool', $this->context->language->iso_code),
        ]);

        $this->setTemplate('configure.tpl');
    }

    private function getOrderStates()
    {
        $idLang = (int)$this->context->language->id;
        return OrderState::getOrderStates($idLang);
    }

    private function findOrderIds($dateFromSql, $dateToSql, array $states)
    {
        $where = [];

        if ($dateFromSql !== '') {
            $where[] = "o.date_add >= '" . $dateFromSql . "'";
        }
        if ($dateToSql !== '') {
            $where[] = "o.date_add <= '" . $dateToSql . "'";
        }
        if (!empty($states)) {
            $where[] = "o.current_state IN (" . implode(',', array_map('intval', $states)) . ")";
        }

        $sql = "SELECT o.id_order
                FROM " . _DB_PREFIX_ . "orders o
                " . (!empty($where) ? "WHERE " . implode(' AND ', $where) : "") . "
                ORDER BY o.id_order DESC";

        $rows = Db::getInstance()->executeS($sql);
        $ids = [];
        if (is_array($rows)) {
            foreach ($rows as $r) {
                $ids[] = (int)$r['id_order'];
            }
        }
        return $ids;
    }
}
