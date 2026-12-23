<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Handles displaying the ubicast block.
 *
 * @package    block_ubicast
 * @copyright  2019 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_ubicast extends block_base {

    /**
     * Init.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_ubicast');
    }

    /**
     * Indicate if several instance can be created for one course.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * Indicate if the instance can be configured.
     *
     * @return bool
     */
    public function instance_allow_config() {
        return true;
    }

    /**
     * Indicate that the block has global (site-level) configuration.
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * Locations where the block can be displayed.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true, 'my' => false];
    }

    /**
     * Override some vars with settings.
     */
    public function specialization() {
        if (empty($this->config->title)) {
            $this->title = get_string('pluginname', 'block_ubicast');
        } else {
            $this->title = $this->config->title;
        }
    }

    /**
     * Save the instance configuration.
     *
     * The resource ID is cleaned with the helper shared with the other UbiCast plugins, so that a
     * pasted Nudgis URL (e.g. a permalink) is replaced by the resource ID it contains.
     *
     * @param stdClass $data The configuration data submitted by the form.
     * @param bool $nolongerused Not used.
     */
    public function instance_config_save($data, $nolongerused = false) {
        if (isset($data->resourceid)) {
            $data->resourceid = \mod_ubicast\local\resource_id::clean($data->resourceid);
        }
        parent::instance_config_save($data, $nolongerused);
    }

    /**
     * Returns the block content.
     *
     * @return string
     */
    public function get_content() {
        global $CFG, $SITE, $USER, $DB, $COURSE;

        if ($this->content !== null) {
            return $this->content;
        }

        // Initalise block content object.
        $this->content = new stdClass;
        $this->content->text = '';
        $this->content->footer = '';

        // Resolve the resource ID: use the instance configuration when set, otherwise fall back to
        // the global default setting (which itself defaults to 'sync').
        $resourceid = (isset($this->config) && !empty($this->config->resourceid)) ? $this->config->resourceid : '';
        if (empty($resourceid)) {
            // Fall back to the global default, which may be empty to restore the unconfigured behaviour.
            $resourceid = get_config('block_ubicast', 'default_resourceid');
        }

        if (empty($resourceid)) {
            // No resource ID configured and no global default set.
            $this->content->text = get_string('unconfigured_message', 'block_ubicast');
            return $this->content;
        }

        if (isloggedin()) {
            $src = 'src="' . $CFG->wwwroot . '/blocks/ubicast/lti.php?id=' . $COURSE->id . '&oid=' . $resourceid;
            if (isset($this->config->types)) {
                $filters = ['itemType' => $this->config->types];
                $src .= '&filters=' . urlencode(json_encode($filters));
            }
            if (isset($this->config->orderby)) {
                $src .= '&orderBy=' . $this->config->orderby;
            }
            $src .= '"';
            $height = (isset($this->config) && !empty($this->config->height)) ? $this->config->height : 400;
            $style = 'height="' . $height . 'px" width="100%"';
            $allow = 'webkitallowfullscreen mozallowfullscreen allowfullscreen';
            $this->content->text = '<iframe id="contentframe" ' . $style . ' ' . $src . ' ' . $allow . '></iframe>';
        }
        return $this->content;
    }
}
