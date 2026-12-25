// The default UI set kit pages and the shell render with. Kit pages import UI only from `@kit/ui`, an alias for this file:
// point `@kit/ui` at your own module that exports the same names and props (see ./contract.ts) and kit pages render your
// components. The default implementation wraps the shadcn-vue primitives in `@/components/ui` and Reka UI.
export { default as AppearanceChoice } from './Appearance/AppearanceChoice.vue';
export { default as AppearanceToggle } from './Appearance/AppearanceToggle.vue';
export { initializeTheme, useAppearance } from './Appearance/useAppearance';
export { browserTimezone, syncTimezoneCookie } from './timezone';
export { default as Placeholder } from './Feedback/Placeholder.vue';
export { default as Badge } from './Feedback/Badge.vue';
export { default as ColourDot } from './Feedback/ColourDot.vue';
export { default as ToneLabel } from './Feedback/ToneLabel.vue';
export { default as Meter } from './Feedback/Meter.vue';
// How far a task that finishes has got (an upload, an import); `value` null is indeterminate while it starts (docs/text.md).
export { default as ProgressBar } from './Feedback/ProgressBar.vue';
// A route-driven calendar on the host's free FullCalendar: the server's period, nav URLs and events; emits select, open and change, never saves (docs/calendar.md).
export { default as Calendar } from './Calendar/Calendar.vue';
export {
    calendarClasses,
    type CalendarChange,
    type CalendarEvent,
    type CalendarEventVariant,
    type CalendarNav,
    type CalendarOpen,
    type CalendarSlot,
    type CalendarView,
} from './Calendar/calendar';
// Resources down, days across, events as cards on the host's FullCalendar: moves by drag or "Move to…", asked of `beforeMove` first; emits move, never saves (docs/calendar.md).
export { default as ResourceBoard } from './Calendar/ResourceBoard.vue';
export {
    cellKey,
    resourceBoardPlugin,
    type BoardDay,
    type BoardEvent,
    type BoardMove,
    type BoardMoveCheck,
    type BoardResource,
    type BoardSlotBadge,
} from './Calendar/resourceBoard';
// One day, rooms down (grouped, collapsible) and hours across on the host's FullCalendar: bars by start and end, drag, resize, "Move to…" and step keys,
// asked of `beforeMove` first; click-to-book; emits move, create and open, never saves (docs/calendar.md).
export { default as ResourceTimeline } from './Calendar/ResourceTimeline.vue';
// A legend's key drawn with a bar's tone and variant, hatch included.
export { default as TimelineSwatch } from './Calendar/TimelineSwatch.vue';
export {
    minutesOf,
    resourceTimelinePlugin,
    timeOf,
    type TimelineBlock,
    type TimelineEvent,
    type TimelineGroup,
    type TimelineMove,
    type TimelineMoveCheck,
    type TimelineResource,
    type TimelineSlot,
    type WeekDay,
    type WeekEvent,
} from './Calendar/resourceTimeline';
// Read-only zoom views for a Day / Week / Month / Year switch (docs/calendar.md): the server does the date sums and sends fills, counts and URLs; these
// draw and link. A week of rooms with bars (a count where bars get too narrow), a month of linked days, a year as a heat map with one tab stop.
export { default as ResourceWeek } from './Calendar/ResourceWeek.vue';
export { default as MonthHeat } from './Calendar/MonthHeat.vue';
export { default as YearHeat } from './Calendar/YearHeat.vue';
export {
    BOOKINGS,
    heatLevel,
    heatName,
    type HeatDay,
    type HeatMonth,
    type HeatNoun,
    type HeatWeek,
} from './Calendar/heat';
export { TONES, toneOf, type Tone } from './Feedback/tones';
export { default as FaintBackdrop } from './Surface/FaintBackdrop.vue';
export { default as EmptyState } from './Feedback/EmptyState.vue';
export { default as DoneState } from './Feedback/DoneState.vue';
export { default as Alert } from './Feedback/Alert.vue';
export { default as PasskeyOffer } from './Feedback/PasskeyOffer.vue';
export {
    confirmPasskeyPassword,
    passkeyName,
    passkeySignInSupported,
    passkeysSupported,
    registerPasskey,
    signInWithPasskey,
} from './Feedback/passkeyOffer';
export { alertVariants } from './Feedback/alertVariants';
export type { AlertTier, AlertVariant } from './Feedback/alertVariants';
// An announcement laid over a stage or slide (docs/stage-notice.md).
export { default as StageNotice } from './Feedback/StageNotice.vue';
export { default as Checklist } from './Feedback/Checklist.vue';
export { default as FinalizeControl } from './Feedback/FinalizeControl.vue';
export { default as FinalizedBanner } from './Feedback/FinalizedBanner.vue';
export {
    CHECKLIST_STATES,
    checklistMessage,
    checklistProgress,
    type ChecklistAction,
    type ChecklistError,
    type ChecklistItem,
    type ChecklistProgress,
    type ChecklistState,
    type ServerChecklistProgress,
} from './Feedback/checklist';
export { useChecklist } from './Feedback/useChecklist';
export { useModalVisit } from './Overlay/useModalVisit';
export {
    createRowSaver,
    rollupRowSaves,
    rowSaveFailure,
    type RowSaveState,
    type RowSaveResult,
    type RowVersion,
} from './Form/rowSave';
export { useRowAutosave } from './Form/useRowAutosave';
export { default as RowSaveStatus } from './Form/RowSaveStatus.vue';
export {
    default as MediaCollection,
    type MediaItem,
    type MediaCollectionData,
    type MediaTileAction,
} from './Media/MediaCollection.vue';
// The media family (docs/media.md): a read-only gallery with a lightbox, a square thumbnail, the empty photo tile, a stack with its fanout, and one photo slot.
export {
    default as MediaGallery,
    type GalleryItem,
} from './Media/MediaGallery.vue';
export {
    default as MediaThumbnail,
    type MediaPicture,
} from './Media/MediaThumbnail.vue';
export { default as PhotoTile } from './Media/PhotoTile.vue';
export { default as ItemStack, type StackItem } from './Media/ItemStack.vue';
export {
    default as PhotoField,
    type PhotoSource,
} from './Media/PhotoField.vue';
export {
    directUpload,
    tooLarge,
    DirectUploadError,
    UploadTooLargeError,
    type DirectRoutes,
    type DirectTicketRoutes,
} from './Form/directUpload';
export { default as FileList, type FileListItem } from './Media/FileList.vue';
export { fileExtension, fileSize } from './Media/fileList';
export {
    stageNoticeClass,
    type StageNoticePlacement,
    type StageNoticeTone,
} from './Feedback/stageNotice';
// The app's one toast renderer, mounted by the shell; it renders the server's flashed `toast` (toasts.md). Sticky bottom bars register with useStickyBars.
export { default as Toaster } from './Feedback/Toaster.vue';
// With kit.toasts.driver `inertiaui`: the app hands over inertiaui/notifications' Toaster and toast() once (toasts.md#inertia-notifications).
export {
    bridgeInertiaUIToasts,
    bridgeNotificationCentre,
    type InertiaUIToasts,
    type NotificationCentreParts,
} from './Feedback/inertiaui';
// With kit.notification_centre.enabled: the shell's bell, inertiaui/notifications' NotificationCenter handed over with bridgeNotificationCentre (notification-centre.md).
export { default as NotificationCentre } from './Feedback/NotificationCentre.vue';
// With kit.notification_centre.page: the notifications page's list, inertiaui/notifications' NotificationList (notification-centre.md#the-notifications-page).
export { default as NotificationCentreList } from './Feedback/NotificationCentreList.vue';
// With kit.notification_centre.preferences: the account's Notifications page body, inertiaui/notifications' NotificationPreferences handed over in the same call.
export { default as NotificationPreferences } from './Feedback/NotificationPreferences.vue';
export { useStickyBars } from './Layout/stickyBars';
export { default as Avatar } from './Layout/Avatar.vue';
export { avatarColor, avatarPalette } from './Layout/avatarColor';
// Vertical rhythm (Stack), titled page regions (PageSection) and page columns (PageGrid, PageGridItem): the page's spacing, with no outer margins on children.
export { default as Stack } from './Layout/Stack.vue';
// Deprecated: BlockStack renders a Stack and is removed in the next release.
export { default as BlockStack } from './Layout/BlockStack.vue';
export { default as PageSection } from './Layout/PageSection.vue';
// Section shapes for settings, connection and detail pages, and divided rows (docs/settings-section.md, connection-card.md, detail-section.md, list.md).
export { default as SettingsSection } from './Layout/SettingsSection.vue';
export { default as ConnectionCard } from './Layout/ConnectionCard.vue';
export { default as DetailSection } from './Layout/DetailSection.vue';
export { default as List } from './Layout/List.vue';
export { default as ListRow } from './Layout/ListRow.vue';
export { default as PageGrid } from './Layout/PageGrid.vue';
export { default as PageGridItem } from './Layout/PageGridItem.vue';
// A page's aside column: sections spaced with the page's gap, sticky only while it fits the viewport (docs/page-rhythm.md).
export { default as PageAside } from './Layout/PageAside.vue';
export { default as Toolbar } from './Layout/Toolbar.vue';
export { default as Button } from './Form/Button.vue';
export type { VisitData, VisitValue } from './Form/Button.vue';
export { default as InputCheckbox } from './Form/InputCheckbox.vue';
/** @deprecated Use InputCheckbox; removed in 0.4. */
export { default as Checkbox } from './Form/InputCheckbox.vue';
export { default as InputSwitch } from './Form/InputSwitch.vue';
export { default as DataTable } from './Table/DataTable.vue';
// A frozen document's table (an invoice's lines, a statement): caption, typed columns, totals in a <tfoot>; no sorting or selection.
export {
    default as LineItems,
    type LineItemsColumn,
    type LineItemsTotal,
} from './Table/LineItems.vue';
export { rowName, type RowLabel } from './Table/rowLabel';
export { default as Dialog } from './Overlay/Dialog.vue';
export { confirmationData, typedMatches } from './Overlay/confirmText';
export { default as Modal } from './Overlay/Modal.vue';
// A non-modal popover anchored to a trigger (Popover.md); a bottom sheet on phones.
export { default as Popover } from './Overlay/Popover.vue';
export type {
    PopoverDismiss,
    PopoverMessages,
    PopoverWidth,
} from './Overlay/popover';
export { default as Field } from './Form/Field.vue';
export { default as Page } from './Layout/Page.vue';
// The trail above a page's heading; <Page> draws it in the shell, a page without <Page> renders it itself.
export { default as Breadcrumbs } from './Layout/Breadcrumbs.vue';
// A thin status strip the shell draws in its pinned top stack (test mode, a support session), and the outlet the Workspace Layout renders them in (docs/shell.md#notices).
export { default as ShellNotice } from './Layout/ShellNotice.vue';
export { default as ShellNotices } from './Layout/ShellNotices.vue';
export type { ShellNoticeAction, ShellNoticeTone } from './Layout/shellNotices';
export { default as FileInput } from './Form/FileInput.vue';
export { default as FormActions } from './Form/FormActions.vue';
// One role="alert" line for an error that belongs to no input (a stale lock_version, a row action's or a refund's refusal); FormActions' form error line.
export { default as FormError } from './Form/FormError.vue';
export { default as FormCard } from './Form/FormCard.vue';
// A seamless composer: one quiet field that opens in place to write, with its tools and Post (docs/composer.md).
export { default as Composer } from './Form/Composer.vue';
export { default as FormFieldset } from './Form/FormFieldset.vue';
export { default as FormStatus } from './Form/FormStatus.vue';
// A public form's bot trap, from the server's Honeypot::field() (docs/honeypot.md).
export { default as Honeypot } from './Form/Honeypot.vue';
// A download or new-tab submit by a native hidden form on <body>, which outlives a closing modal (docs/form-link.md): the control, the function, and validate-then-open.
export { default as FormLink } from './Form/FormLink.vue';
export { default as ScriptForm } from './Form/ScriptForm.vue';
export { hiddenFields, submitHiddenForm } from './Form/hiddenForm';
export type {
    HiddenFormMethod,
    HiddenFormOptions,
    HiddenFormValue,
} from './Form/hiddenForm';
export { useNewTabForm } from './Form/useNewTabForm';
export type { NewTabFormOptions } from './Form/useNewTabForm';
// A form saved by the app's own async handler (fetch, useHttp through httpSubmit, a socket), never an Inertia visit (submitForm.ts): FormCard, FormActions and Workbench take it as :form.
export {
    SubmitError,
    httpSubmit,
    isSubmitForm,
    useSubmitForm,
    SUBMIT_MESSAGE_MAX,
    SAVE_FAILURE_MESSAGES,
} from './Form/submitForm';
export type {
    HttpSubmitHooks,
    SubmitForm,
    SubmitFormErrors,
    SubmitFormOptions,
} from './Form/submitForm';
// Work the form doesn't see yet (an upload, an autosave) that the leave-page guard counts as unsaved (pendingWork.ts); BulkDrop's uploads join it.
export { createPendingWork, usePendingWork } from './Form/pendingWork';
export type { PendingWork } from './Form/pendingWork';
// The leave-page guard on its own (formFrame.ts), for a page whose unsaved state no FormActions or Workbench `:form` sees: its dirty check, the Dialog's
// `askLeave` and `leave`, and `confirmLeave` for its own Cancel (docs/submit-form.md › Leaving the page).
export { useLeaveGuard } from './Form/formFrame';
// A form someone may read but not change (LockedForm.md): the wrapper, the renderless EditOnly for caller-owned edit actions, and the context every kit control reads.
export { default as LockedForm } from './Form/LockedForm.vue';
export { default as EditOnly } from './Form/EditOnly.vue';
export { useLocked } from './Form/useLocked';
export type { LockedState } from './Form/locked';
export { default as Input } from './Form/Input.vue';
export { default as PasswordInput } from './Form/PasswordInput.vue';
export { default as PasswordRules } from './Form/PasswordRules.vue';
export { default as SectionIcon } from './Layout/SectionIcon.vue';
export { recentSettings, rememberSetting } from './Layout/settingsRecent';
export { default as SettingsFrame } from './Layout/SettingsFrame.vue';
export { default as Section } from './Form/Section.vue';
/** @deprecated Use InputSelect, the kit's rich select; Select stays until 0.4. */
export { default as Select } from './Form/Select.vue';
export { default as InputSelect } from './Form/InputSelect.vue';
export type {
    InputSelectGroup,
    InputSelectMessages,
    InputSelectOption,
    InputSelectOptions,
    InputSelectValue,
} from './Form/inputSelect';
export { default as InputTags } from './Form/InputTags.vue';
export { addTags, splitTags } from './Form/tags';
export type { TagRejection, TagRules, TagsMessages } from './Form/tags';
export { default as Textarea } from './Form/Textarea.vue';
export { default as RadioCardGroup } from './Form/RadioCardGroup.vue';
export { default as CheckboxCardGroup } from './Form/CheckboxCardGroup.vue';
// One image the page already has, from a wrap of 56 or 64px thumbnails: a radiogroup with an optional "none" tile (docs/image-choice.md).
export { default as ImageChoice } from './Form/ImageChoice.vue';
export type { ImageChoiceImage } from './Form/ImageChoice.vue';
export { default as InputRichText } from './Form/InputRichText.vue';
export {
    emptyDocument,
    isImageSource,
    isSafeColor,
    isSafeFontFamily,
    isSafeFontSize,
    isSafeLink,
    RICH_TEXT_ALLOW,
    RICH_TEXT_TOOLS,
    splitImageFiles,
    type RichImage,
    type RichTextAlign,
    type RichTextAllow,
    type RichTextStyleMark,
    type ContentError,
    type FileIntent,
    type RichBlock,
    type RichDocument,
    type RichInline,
    type RichListItem,
    type RichMark,
    type RichTextTool,
} from './Form/richText';
export type { RadioCardOption } from './Form/RadioCardGroup.vue';
export type { CheckboxCardOption } from './Form/CheckboxCardGroup.vue';
export { default as SegmentedToggle } from './Form/SegmentedToggle.vue';
export { default as SwatchPicker } from './Form/SwatchPicker.vue';
export {
    contrastRatio,
    luminance,
    markColour,
    normaliseHex,
} from './Form/swatch';
export { echoLiveTransport, listenerLiveTransport } from './Live/liveTransport';
export type {
    EchoChannelLike,
    EchoLike,
    EchoLiveOptions,
    KitLiveChannel,
    KitLiveTransport,
    ListenerLiveOptions,
    LiveListen,
} from './Live/liveTransport';
export { useIsLive, useLiveFallbackPoll } from './Live/useLive';
export type { LiveFallbackPollOptions } from './Live/useLive';
export { default as Slider } from './Form/Slider.vue';
export type { SegmentedToggleOption } from './Form/SegmentedToggle.vue';
export { default as EmojiTray } from './Form/EmojiTray.vue';
export { DEFAULT_REACTIONS } from './Form/emojiTray';
export type { EmojiReaction } from './Form/emojiTray';
export { default as TimezoneSelect } from './Form/TimezoneSelect.vue';
export { default as AddressFieldset } from './Form/AddressFieldset.vue';
/** @deprecated Use TextAddress, which it is; removed in the next minor release. */
export { default as AddressText } from './Text/TextAddress.vue';
export { default as RegionSelect } from './Form/RegionSelect.vue';
// An AI key's model: the provider's models by name from AiModels::picker(), the default preselected, free text for one not listed (docs/ai-models.md).
export { default as ModelSelect } from './Form/ModelSelect.vue';
export type { AiModelPicker } from './Form/ModelSelect.vue';
export { default as AiKeysSection } from './Settings/AiKeysSection.vue';
export type {
    AiKeyRow,
    AiKeyStatus,
    AiKeysSectionProps,
} from './Settings/aiKeys';
export {
    addressLines,
    countryName,
    normalizePostal,
    regionName,
    regionOptions,
} from './Form/address';
export type {
    Address,
    AddressMessages,
    AddressPart,
    Region,
} from './Form/address';
export { default as RowActions } from './Table/RowActions.vue';
// The index page's pieces around DataTable: the search-and-filters toolbar, the bulk bar for selected rows and the selection model (DataTable uses all three).
export { default as IndexToolbar } from './Table/IndexToolbar.vue';
export { default as FilterPopover } from './Table/FilterPopover.vue';
export type {
    FilterDescriptor,
    FilterKind,
    FilterOption,
    FilterValues,
} from './Table/filters';
export { default as BulkBar } from './Table/BulkBar.vue';
export {
    emptySelection,
    isSelected,
    pageState,
    toggle as toggleSelection,
    togglePage,
    type Selection,
} from './Table/selection';
// DataTable over rows the page holds: the same table shape, built in the browser (docs/data-table.md, "Rows the page already holds").
export { useLocalTable } from './Table/useLocalTable';
export {
    localTable,
    type LocalTableColumn,
    type LocalTableFilter,
    type LocalTableOptions,
    type LocalTablePatch,
    type LocalTableQuery,
} from './Table/localTable';
export {
    DropdownMenu,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
export {
    Sheet,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
// The host's menu and sheet panels, still under prefers-reduced-motion (Overlay/stillPanels.ts): no slide or zoom as they open and close.
export {
    DropdownMenuContent,
    DropdownMenuSubContent,
    SheetContent,
} from './Overlay/stillPanels';
export { default as InputDate } from './Form/InputDate.vue';
// InputDate with an empty state ("Not set") and Clear, v-model and a FormCard span (docs/date-pickers.md).
export { default as InputCalendarDate } from './Form/InputCalendarDate.vue';
// A booking's time on a few hours of one room's day: two-way bound to From ('HH:mm') and For (minutes), dragged, resized or stepped by keys, red over taken time.
export { default as SlotField } from './Form/SlotField.vue';
export { default as InputDateRange } from './Form/InputDateRange.vue';
export { default as InputMonth } from './Form/InputMonth.vue';
export { default as InputYear } from './Form/InputYear.vue';
export { default as InputTime } from './Form/InputTime.vue';
export { default as InputTimeRange } from './Form/InputTimeRange.vue';
export {
    isDate,
    isMonth,
    isYear,
    isTime,
    toInstant,
    fromInstant,
    type DateRange,
    type NullableDateRange,
} from './Form/dateInput';
export { default as InputNumber } from './Form/InputNumber.vue';
export { default as InputMoney } from './Form/InputMoney.vue';
/** @deprecated Use InputNumber; removed in 0.4. */
export { default as NumberInput } from './Form/InputNumber.vue';
export { default as Amount } from './Form/Amount.vue';
export { numberDefaults, numberFormat } from './Form/number';
export type { NumberDefaults, NumberKind, NumberOptions } from './Form/number';
export { default as Repeater } from './Form/Repeater.vue';
export type { RepeaterRow } from './Form/repeaterState';
export { default as ScrollList } from './List/ScrollList.vue';
export { useScrollList } from './List/useScrollList';
export type { ListAction, ListItem, ScrollPayload } from './List/useScrollList';
export { default as ActivityStream } from './Feed/ActivityStream.vue';
export { useCursorFeed, type CursorFeedConfig } from './Feed/useCursorFeed';
export {
    ACTIVITY_TONES,
    activitySections,
    activityTone,
    createCursorFeed,
    trustedHtml,
    type ActivityDay,
    type ActivityEntry,
    type ActivityHeadline,
    type ActivityMeta,
    type ActivityTone,
    type CursorFeedPage,
} from './Feed/activity';
export type * from './contract';
// Computed values with their working (ComputedValue.md).
export { default as ComputedValue } from './Explanation/ComputedValue.vue';
export { default as ComputedValueRoot } from './Explanation/ComputedValueRoot.vue';
export { default as ComputedValueScope } from './Explanation/ComputedValueScope.vue';
export { default as ComputedValueToggle } from './Explanation/ComputedValueToggle.vue';
export type * from './Explanation/explanation.generated';
// Page actions: FloatingToolbar with its surface context, ActionBar over server descriptors, and SectionHeader (FloatingToolbar.md, ActionBar.md, SectionHeader.md).
export { default as FloatingToolbar } from './Layout/FloatingToolbar.vue';
export { default as FloatingToolbarDot } from './Layout/FloatingToolbarDot.vue';
export { runToolbarAction, type ToolbarAction } from './Layout/toolbarAction';
export {
    anchorToolbar,
    unionRect,
    type AnchorRect,
    type ToolbarAnchor,
} from './Layout/toolbarAnchor';
// A disclosure section (inspector sections): a real button with aria-expanded/aria-controls, `v-model:open`, content hidden while closed.
export { default as Collapsible } from './Layout/Collapsible.vue';
export { default as DescriptionList } from './Layout/DescriptionList.vue';
export type { DescriptionItem } from './Layout/DescriptionList.vue';
// The page's own bottom-edge bar (registered with useStickyBars, like FloatingToolbar) and the end-of-page Back to top.
export { default as StickyBar } from './Layout/StickyBar.vue';
export { default as PageEnd } from './Layout/PageEnd.vue';
// Global search's field and its client rules; the shell's GlobalSearch places it in the header (docs/search.md).
export { default as SearchBox } from './Search/SearchBox.vue';
export {
    flatten as flattenSearch,
    move as moveSearch,
    opensSearch,
    type SearchGroup,
    type SearchResult,
} from './Search/search';
export { default as Surface } from './Surface/Surface.vue';
export {
    groundCard,
    provideCard,
    provideSurface,
    tintedGround,
    useGroundSurface,
    useInCard,
    useSurface,
} from './Surface/surface';
export type { Surface as SurfaceContext } from './Surface/surface';
export { default as ActionBar } from './Action/ActionBar.vue';
// Running descriptors from a page's own buttons, rows and menus: one runner, its dialogs hosted once (confirm, prompt, a host form), and the menu rows for a list.
export { default as ActionDialogs } from './Action/ActionDialogs.vue';
export { default as ActionMenuItems } from './Action/ActionMenuItems.vue';
export { useActionRunner, type ActionRunner } from './Action/actionRunner';
export { default as ActionLabel } from './Action/ActionLabel.vue';
// A form's own actions in one row, or stacked full-width for an auth-style card (docs/action-group.md).
export { default as ActionGroup } from './Action/ActionGroup.vue';
export { default as ButtonGroup } from './Action/ButtonGroup.vue';
export {
    isNavigation,
    layoutActions,
    placeActions,
} from './Action/actionPlacement';
export type { ActionDescriptor, ActionLayout } from './Action/actionPlacement';
export {
    fitActions,
    type ActionFit,
    type ActionFitMeasure,
} from './Action/actionFit';
export { default as SectionHeader } from './Layout/SectionHeader.vue';
// A list's one "see all" link, from the server's SeeAll descriptor: "All cases →" in a card's footer or header (docs/see-all.md).
export { default as SeeAllLink } from './Action/SeeAllLink.vue';
export { seeAllPlacement, type SeeAll } from './Action/seeAll';
// The menu family (Dropdown.md and its relatives, ButtonDropdown.md), over the shared MenuPanel (internal, not exported). Items must sit inside one of these menus or ButtonGroup's `menu` slot. Menu/DropdownMenu.vue (auto-wrapping items) is not exported: its name is the shadcn primitive's above.
export { default as Dropdown } from './Menu/Dropdown.vue';
export { default as DropdownItem } from './Menu/DropdownItem.vue';
export { default as DropdownLink } from './Menu/DropdownLink.vue';
export { default as DropdownConfirm } from './Menu/DropdownConfirm.vue';
export { default as DropdownAction } from './Menu/DropdownAction.vue';
export { default as InertiaAction } from './Action/InertiaAction.vue';
// Cards (docs/cards.md): a Surface in parts, and the record, summary and action cards built from them.
export { default as Card } from './Card/Card.vue';
export { default as CardHeader } from './Card/CardHeader.vue';
export { default as CardBody } from './Card/CardBody.vue';
export { default as CardFooter } from './Card/CardFooter.vue';
export { default as CardBanner } from './Card/CardBanner.vue';
export { default as RecordCard } from './Card/RecordCard.vue';
export { default as SummaryCard } from './Card/SummaryCard.vue';
// A section showing a collection (docs/collection-section.md): title linked to its see-all, segments, sort, empty state, scroll and the see-all footer.
// CollectionCard is the same section on a Card, from the same descriptor.
export { default as CollectionSection } from './Layout/CollectionSection.vue';
export { default as CollectionCard } from './Card/CollectionCard.vue';
export type {
    CollectionAction,
    CollectionSectionData,
    CollectionSegment,
    CollectionSort,
} from './Layout/collectionSection';
export { default as ActionCard } from './Card/ActionCard.vue';
export { CARD_TONES, type CardTone, type CardVariant } from './Card/cardTone';
export type { MenuSubject } from './Menu/menuSubject';
export {
    normalAction,
    type SingleAction,
    type LegacyAction,
} from './Action/singleAction';
export { default as DropdownDelete } from './Menu/DropdownDelete.vue';
export { default as DropdownModalLink } from './Menu/DropdownModalLink.vue';
export {
    useMenuPanel,
    menuPanelKey,
    type MenuPanelApi,
} from './Menu/useMenuPanel';
export { default as ButtonDropdown } from './Action/ButtonDropdown.vue';
// Split work and its context (SplitPane.md) and the one dropzone (BulkDrop.md §9).
export { default as SplitPane } from './Layout/SplitPane.vue';
export { default as PaneScroll } from './Layout/PaneScroll.vue';
export { default as PaneTabs } from './Layout/PaneTabs.vue';
export { default as PageTabs } from './Layout/PageTabs.vue';
// A dashboard widget frame and in-place segment links (docs/widgets.md).
export { default as Widget } from './Layout/Widget.vue';
export { default as WidgetHeader } from './Layout/WidgetHeader.vue';
export type { WidgetDescriptor, WidgetEmpty } from './Layout/Widget.vue';
export { default as SegmentLinks } from './Layout/SegmentLinks.vue';
export type { SegmentLink } from './Layout/SegmentLinks.vue';
export { default as PaneToggle } from './Layout/PaneToggle.vue';
export type { SplitPreference } from './Layout/splitState';
export { default as BulkDrop } from './Form/BulkDrop.vue';
export {
    captureDrop,
    capturePaste,
    checkSelection,
    describeProblem,
    setCaptureFiles,
} from './Form/captureFiles';
// A multi-pane editing surface for a sequence of items with a live preview (docs/workbench.md).
export { default as Workbench } from './Workbench/Workbench.vue';
export { default as WorkbenchNavigator } from './Workbench/WorkbenchNavigator.vue';
export { default as WorkbenchInspector } from './Workbench/WorkbenchInspector.vue';
export { default as WorkbenchZoom } from './Workbench/WorkbenchZoom.vue';
export {
    useWorkbench,
    releaseWorkbench,
    type WorkbenchStore,
    type ReorderAction,
} from './Workbench/useWorkbench';
export {
    DOCUMENT,
    FALLBACK,
    type WorkbenchItem,
    type WorkbenchMode,
    type WorkbenchRegion,
    type ZoomState,
    type SaveState,
    type InspectorContext,
    type InspectorScope,
    type WorkbenchElement,
} from './Workbench/workbench';
export type {
    WorkbenchLayout,
    LayoutPreference,
    LayoutState,
} from './Workbench/workbenchLayout';
export {
    provideWorkbenchStage,
    useWorkbenchStage,
    selectedRects,
    elementAttributeName,
    DEFAULT_ELEMENT_ATTRIBUTE,
    type WorkbenchStageContext,
} from './Workbench/workbenchStage';
// Dates and times shown to the viewer (docs/date-time.md): a calendar date never shifts between zones; an instant shows in the viewer's (kitTimezone), a time of day on their clock (kitClock).
export { default as DateTime } from './Data/DateTime.vue';
export {
    formatDateTime,
    fullDateTime,
    hourCycle,
    isCalendarDate,
    type Clock,
    type DateTimeFormat,
    type DateTimeOptions,
} from './Data/dateTime';
export { useClock, useTimezone } from './Data/useTimezone';
// A long file name, path or URL cut in the middle, its start and tail (a file's extension) kept, to fit the width it is given (docs/middle-truncate.md).
export { default as MiddleTruncate } from './Data/MiddleTruncate.vue';
export {
    middleTruncate,
    truncationKind,
    type MiddleTruncateKind,
    type MiddleTruncation,
} from './Data/middleTruncate';
// Settings › Email sending's labels: the From line, the live address preview, each DNS record's purpose and full name, and Last checked in the viewer's zone.
export {
    checkedAtLabel,
    fromLine,
    fromPreview,
    fullRecordName,
    recordKind,
    type MailDnsRecord,
} from './Data/mailSending';
// A button that copies a value, claiming success only once the clipboard write resolves: TextCopy's button form, under its own name.
export { default as CopyButton } from './Action/CopyButton.vue';
// The Text family (docs/text.md): read-only text on a page. Prose, raw code or output, tables, long and truncated text, copyable text and fields,
// numbers, addresses, chips and tags, an inline link, one clipboard helper behind every copy. TextMarkdown and renderMarkdown render user-authored Markdown safely (docs/markdown.md).
export { default as TextProse } from './Text/TextProse.vue';
export { default as TextMarkdown } from './Text/TextMarkdown.vue';
export { renderMarkdown, type MarkdownOptions } from './Text/markdown';
export { default as TextCode } from './Text/TextCode.vue';
export { default as TextTable } from './Text/TextTable.vue';
export { default as TextLong } from './Text/TextLong.vue';
export { default as TextLink } from './Text/TextLink.vue';
export { default as EmailMessage } from './Text/EmailMessage.vue';
export { default as BusyIndicator } from './Feedback/BusyIndicator.vue';
export { default as Spinner } from './Feedback/BusyIndicator.vue';
export { reveal } from './Layout/reveal';
export { applyFormDefaults } from './Form/formDefaults';
export { keepHistoryFresh } from './Form/freshHistory';
export { keepFormsOnFailure, sendPageIdentity } from './Form/formFrame';
export { kitPageHeaders } from './Form/pageIdentity';
export type { PageSession } from './Form/pageIdentity';
export type { SaveFailure, SaveFailureKind } from './Form/formFrame';
export { default as TextTruncate } from './Text/TextTruncate.vue';
export { default as TextCopy } from './Text/TextCopy.vue';
export { default as CopyField } from './Text/CopyField.vue';
export { default as TextNumeric } from './Text/TextNumeric.vue';
export { default as TextAddress } from './Text/TextAddress.vue';
export { default as TextChips } from './Text/TextChips.vue';
export { default as TextTags } from './Text/TextTags.vue';
// A record's flags and tags (docs/flags.md): flags first, wrapping, "+N more" only past `max`.
export { default as TagList } from './Text/TagList.vue';
export { shownTags, type TagItem } from './Text/tagList';
export { copyText } from './Text/copy';
export { useCopy, type CopyState } from './Text/useCopy';
export {
    badgeItems,
    formatNumeric,
    isNumeric,
    longTextCut,
    textLines,
    type ClampLines,
    type NumericOptions,
    type TextChip,
    type TextSize,
} from './Text/text';
/** @deprecated Use TextCode; removed in the next minor release. */
export { default as ProseCode } from './Text/TextCode.vue';
/** @deprecated Use TextTable; removed in the next minor release. */
export { default as ProseTable } from './Text/TextTable.vue';
/** @deprecated Use TextLong; removed in the next minor release. */
export { default as LongText } from './Text/TextLong.vue';
/** @deprecated Use TextCopy; removed in the next minor release. */
export { default as ClickToCopy } from './Text/TextCopy.vue';
/** @deprecated Use <TextCode card>, which it renders; removed in the next minor release. */
export { default as RawOutputCard } from './Text/RawOutputCard.vue';
/** @deprecated Use Amount for money, or TextNumeric; removed in the next minor release. */
export { default as TextDollars } from './Text/TextDollars.vue';
export { default as SortableList } from './Data/SortableList.vue';
export { default as SortableHandle } from './Data/SortableHandle.vue';
export {
    useSortable,
    moveAnnouncement,
    gripMove,
    type UseSortableOptions,
    type ReorderPersist,
} from './Data/sortable';
// Comments and notes (docs/comments.md): the card they sit on, one comment with its replies and actions, its composer, and a titled thread. Presentational: the
// server sends each comment, composer and action, and every save is the Inertia <Form> or visit it names.
export { default as NoteCard } from './Comment/NoteCard.vue';
export { default as QuickAction } from './Comment/QuickAction.vue';
export { default as CommentItem } from './Comment/CommentItem.vue';
export { default as CommentForm } from './Comment/CommentForm.vue';
export { default as CommentThread } from './Comment/CommentThread.vue';
export {
    COMMENT_TONES,
    type CommentAttachment,
    type CommentAuthor,
    type CommentColour,
    type CommentComposerData,
    type CommentData,
    type CommentGroup,
    type CommentTone,
} from './Comment/comments';
// A link-styled trigger opening a menu of choices, one current (docs/inline-dropdown.md): sort orders, and later a breadcrumb's siblings.
export { default as InlineDropdown } from './Menu/InlineDropdown.vue';
export type { InlineDropdownItem } from './Menu/inlineDropdown';
// Dashboard widget parts (docs/widgets.md): a two-line row with capped badges and one ghost action, and the side summary card bodies.
export { default as WidgetRow } from './Layout/WidgetRow.vue';
export { default as StatusBar } from './Layout/StatusBar.vue';
export { default as StatPair } from './Layout/StatPair.vue';
// Settings blockers and suggestions where they apply (docs/settings-blockers.md).
export { default as SettingBlocker } from './Settings/SettingBlocker.vue';
export { default as SettingSuggestion } from './Settings/SettingSuggestion.vue';
export { default as SettingBlockers } from './Settings/SettingBlockers.vue';
export { default as SettingFixButton } from './Settings/SettingFixButton.vue';
export type { SettingFixAction, SettingFixItem } from './Settings/types';
export { default as Turnstile } from './Turnstile/Turnstile.vue';
