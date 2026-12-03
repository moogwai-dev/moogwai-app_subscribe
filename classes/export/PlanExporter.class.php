<?php
// This file is part of Moogwai - private project

/**
 * Export of a subscription plan definition.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\export;

defined('MOOGWAI_INTERNAL') || die();

use stdClass;
use app_subscribe\context\context_plan;
use app_subscribe\context\context_offer;

/**
 * Builds the definition of a plan : the plan, its items, its offers and the value of each item in each offer.
 *
 * Subscriptions (user data) are not part of the definition. Texts are exported raw (multilang spans and
 * @@PLUGINFILE@@ placeholders kept), with the description files embedded.
 */
class PlanExporter {

    /** Format marker of the document. */
    const FORMAT = 'moogwai-subscribe-plan';

    /** Version of the format. */
    const FORMAT_VERSION = 1;

    /** @var stdClass the plan record */
    protected $plan;

    /**
     * Constructor
     * @param stdClass $plan a plan record.
     */
    public function __construct(stdClass $plan) {
        $this->plan = $plan;
    }

    /**
     * @return string the plan definition as a YAML document.
     */
    public function to_yaml(): string {
        $header = 'Moogwai subscription plan definition - '.$this->plan->name;
        return YamlSerializer::encode($this->export_for_definition(), $header);
    }

    /**
     * @return array the plan definition.
     */
    public function export_for_definition(): array {
        global $DB;

        $planid = (int) $this->plan->id;
        $subscribe = $DB->get_record('app_subscribe', ['id' => $this->plan->subscribeid], '*', MUST_EXIST);
        $items = $DB->get_records('app_subscribe_plan_item', ['planid' => $planid, 'deleted' => 0], 'ordering, id');
        $offers = $DB->get_records('app_subscribe_offer', ['planid' => $planid, 'deleted' => 0], 'ordering, id');

        $def = [
            'format' => self::FORMAT,
            'formatversion' => self::FORMAT_VERSION,
            'subscribe' => [
                'name' => $subscribe->name,
                'appcomponent' => (string) $subscribe->appcomponent,
            ],
            'id' => $planid,
            'name' => $this->plan->name,
            'description' => (string) $this->plan->description,
            'descriptionfiles' => $this->export_files(context_plan::instance($planid)->id, 'plandescription', $planid),
            'enabled' => !empty($this->plan->enabled),
            'ordering' => (int) $this->plan->ordering,
            'items' => [],
            'offers' => [],
        ];

        foreach ($items as $item) {
            $def['items'][] = [
                'shortname' => $item->shortname,
                'name' => $item->name,
                'itemtype' => $item->itemtype,
                'itemvaluetype' => (string) $item->itemvaluetype,
                'ordering' => (int) $item->ordering,
            ];
        }

        foreach ($offers as $offer) {
            $contextid = context_offer::instance($offer->id)->id;
            $def['offers'][] = [
                'name' => $offer->name,
                'description' => (string) $offer->description,
                'descriptionfiles' => $this->export_files($contextid, 'offerdescription', $offer->id),
                'monthlyrate' => (float) $offer->monthlyrate,
                'minengagement' => (int) $offer->minengagement,
                'yearlydiscount' => (int) $offer->yearlydiscount,
                'available' => !empty($offer->available),
                'rolename' => (string) $offer->rolename,
                'ordering' => (int) $offer->ordering,
                'values' => $this->export_offer_values((int) $offer->id, $items),
            ];
        }

        return $def;
    }

    /**
     * Values of an offer, in the plan items order. Items having no value in the offer are omitted.
     * @param int $offerid
     * @param array $items plan item records
     * @return array
     */
    protected function export_offer_values(int $offerid, array $items): array {
        global $DB;

        // Indexed by plan item : the last record wins, as in Offer::load().
        $offeritems = [];
        foreach ($DB->get_records('app_subscribe_offer_item', ['offerid' => $offerid, 'deleted' => 0], 'id') as $rec) {
            $offeritems[$rec->planitemid] = $rec;
        }

        $values = [];
        foreach ($items as $item) {
            if (!isset($offeritems[$item->id])) {
                continue;
            }
            $rec = $offeritems[$item->id];
            switch ($item->itemvaluetype) {
                case 'bool':
                    $value = !empty($rec->intvalue);
                    break;
                case 'int':
                    $value = (int) $rec->intvalue;
                    break;
                case 'float':
                    $value = (float) $rec->floatvalue;
                    break;
                default:
                    $value = (string) $rec->stringvalue;
            }
            $values[] = ['item' => $item->shortname, 'value' => $value];
        }
        return $values;
    }

    /**
     * Files of a description area, base64 encoded.
     * @param int $contextid
     * @param string $filearea
     * @param int $itemid
     * @return array
     */
    protected function export_files(int $contextid, string $filearea, int $itemid): array {
        $fs = get_file_storage();
        $files = $fs->get_area_files($contextid, 'app_subscribe', $filearea, $itemid, 'filepath, filename', false);

        $result = [];
        foreach ($files as $file) {
            $result[] = [
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
                'content' => base64_encode($file->get_content()),
            ];
        }
        return $result;
    }
}
