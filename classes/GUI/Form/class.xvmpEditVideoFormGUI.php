<?php

declare(strict_types=1);

/* Copyright (c) 1998-2009 ILIAS open source, Extended GPL, see docs/LICENSE */

/**
 * Class xvmpEditVideoFormGUI
 * @author  Theodor Truffer <tt@studer-raimann.ch>
 */
class xvmpEditVideoFormGUI extends xvmpVideoFormGUI
{
    /**
     * @var ilViMPConfigGUI
     */
    protected $parent_gui;
    protected array $medium;

    /**
     * @throws ilCtrlException
     */
    public function __construct($parent_gui, $mid)
    {
        // load the video from the api, not from the cache
        xvmpCacheFactory::getInstance()->delete(xvmpMedium::class . '-' . $mid);
        $this->medium = xvmpMedium::getObjectAsArray($mid);

        parent::__construct($parent_gui);

        $this->ctrl->setParameter($this->parent_gui, xvmpMedium::F_MID, $mid);
        $this->setTitle($this->pl->txt('edit_video'));
    }

    protected function initForm() : void
    {
        $this->addHiddenIdInput();

        $this->addTitleInput();
        $this->addDescriptionInput();
        if (xvmp::ViMPVersionGreaterEquals('4.4.0')) {
            $this->addFileInput(false);
        }

        $this->addFormHeader('metadata');
        $this->addCategoriesInput();
        $this->addTagsInput();
        $this->addCustomInputs();

        $this->addFormHeader('access');
        $this->addPublishedInput();
        $this->addMediaPermissionsInput();

        if (xvmp::ViMPVersionGreaterEquals('4.4.0')) {
            $this->addFormHeader('additional_options');
            $this->addThumbnailInput();
            if (xvmp::ViMPVersionGreaterEquals('4.4.1')) {
                $this->addSubtitleInput();
            }

            if (xvmp::ViMPVersionGreaterEquals('6.5.0')) {
                $this->addEnableDownloadInput();
            }
        }
    }

    protected function storeVideo() : int
    {
        xvmpMedium::update($this->data);
        $this->upload_service->cleanUp();
        return (int) $this->data['mid'];
    }

    protected function addCommandButtons() : void
    {
        if ($this->parent_gui instanceof xvmpOwnVideosGUI) {
            $this->addCommandButton(xvmpOwnVideosGUI::CMD_UPDATE_VIDEO, $this->lng->txt('save'));
            $this->addCommandButton(xvmpGUI::CMD_CANCEL, $this->lng->txt(xvmpGUI::CMD_CANCEL));
        } else {
            $this->addCommandButton(ilVimpPageComponentPluginGUI::CMD_STANDARD, $this->lng->txt('save'));
            $this->addCommandButton(ilVimpPageComponentPluginGUI::CMD_OWN_VIDEOS, $this->lng->txt(xvmpGUI::CMD_CANCEL));
        }
    }

    public function fillForm() : void
    {
        $array = $this->medium;
        $array[xvmpMedium::F_CATEGORIES] = array_keys($this->medium[xvmpMedium::F_CATEGORIES]);
        $subtitles = $this->medium[xvmpMedium::F_SUBTITLES] ?? [];
        foreach ($subtitles as $lang_key => $subtitle_url) {
            $array[xvmpMedium::F_SUBTITLES . '_' . $lang_key] = substr($subtitle_url, strrpos($subtitle_url, '/') + 1);
        }
        $this->setValuesByArray($array);

        // fill thumbnail
        if ($this->medium[xvmpMedium::F_THUMBNAIL]) {
            $item = $this->getItemByPostVar(xvmpMedium::F_THUMBNAIL);
            if ($item instanceof ilImageFileInputGUI) {
                $item->setImage($this->medium[xvmpMedium::F_THUMBNAIL]);
            }
        }
    }

    public function saveForm() : bool
    {
        if (parent::saveForm()) {
            // changelog entry
            xvmpCacheFactory::getInstance()->delete(xvmpMedium::class . '-' . $this->medium['mid']);
            xvmpCacheFactory::getInstance()->delete(xvmpMedium::F_USER_MEDIA . '-' . $this->medium['uid']);
            $new = xvmpMedium::getObjectAsArray($this->medium['mid']);

            xvmpEventLog::logEvent(xvmpEventLog::ACTION_EDIT, $this->parent_gui->getObjId(), $new, $this->medium);
            return true;
        }

        return false;
    }
}
