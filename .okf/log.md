# Log

## 2026-12-02

* **Tests**: ext-posi is a declared, test-only dependency: `require-dev` and `suggest` in composer.json, never `require`; the two memory cases of `tests/Integration/CanvasTest.php` allocate their memory with it and skip, naming ext-posi, where it is not loaded; the README's Testing section and the [testing runbook](/runbooks/testing.md) say so, and `.github/workflows/tests.yml` builds it with the package's own extensions (`posi` in both EXTENSIONS lists, `posix` named on the setup-php line). Run: `tests/Integration/CanvasTest.php`, 6 passed.
* **New**: [UI primitives](/architecture/ui-primitives.md): `GtkCanvas`, a picture in a scrolled window that shows a topside canvas's frame from its memory, registered for `TKCanvas` in `GtkAdapterDriver`. Tests: `tests/Windowless/CanvasTest.php` (the driver makes it, its format) and `tests/Integration/CanvasTest.php` (its pixel size and scale, a frame's memory on its picture, two frames in a row, and its size mail; the two that show a frame need ext-posi for a native address and skip without it).

## 2026-11-28

* **Tests**: `tests/Integration/SaveTest.php` is removed. On the macOS runners the Integration suite stopped in it on every cell (GTK 4.24.1, where `GtkFileDialog` shows an `NSSavePanel` sheet); it passed on the Mac. [Window](/architecture/window.md)

* **For 0.11.4**: [UI primitives](/architecture/ui-primitives.md): `GtkImage` does not refuse a file that holds no picture on GTK 4.22 (Ubuntu 26.04). There `gtk_picture_set_file()` reads what is no raster picture as SVG, an SVG with no size gets 200 x 200, and the picture's paintable is a blank `GdkTexture`, which `showFile()` takes for a picture read; GTK 4.24 (macOS) keeps an empty GtkSvg and the file is refused. Both cases of `tests/Integration/ImageFileTest.php` are skipped until then. The fix needs GTK's own loader, `gdk_texture_new_from_filename()` (a GError for a file it does not read), which ext-gtk does not bind.

* **CI**: `.github/workflows/tests.yml` builds ext-gstreamer from its `0.11.x` branch next to ext-gtk, and installs GStreamer with its `gtk4paintablesink` (Homebrew's `gstreamer` on macOS; the `libgstreamer*-dev`, plugins-base, good, libav and `gstreamer1.0-gtk4` packages on Ubuntu). `require-dev` has jovian/venusian-gstreamer, which requires ext-gstreamer, so `composer update` failed on every cell with ext-gstreamer missing; the `gstreamer` video driver's cases need the sink. The Linux cells run on ubuntu-26.04: 24.04 has no `gstreamer1.0-gtk4` (26.04 has 0.14.4, with GTK 4.22 and GStreamer 1.28), and setup-php serves PHP 8.4 and 8.5, NTS and ZTS, there.

* **Version**: 0.11.3 in composer.json, with ext-gtk `^0.11.3`; nothing else changed.

* **Fix**: the `gstreamer` driver's bar could not seek a recording streamed over the network: its scale's range was set once, when the media loaded, and a network mp3 reports no duration until it plays (GStreamer 1.24 on Ubuntu 24.04: none at load and while paused, 3905 s after 3 s of playing; an mp4 has its duration once loaded), so the scale stayed 0 to 1 s. The scale's range follows the duration each time the bar shows the position. Checked by Angel in stargazer2 on Ubuntu 24.04: a library recording seeks.

## 2026-11-27

* **Update**: [Video](/design/video.md) amendment, approved and built: the `gtk` driver throws `VideoDriverUnsupported` on macOS, and `GtkVideo` catches that one class and has no player (an empty `GtkBox`, `supported()` false, `VideoFailed` with `TKVideo::NO_PLAYER` from topside); a bad driver name still throws. [UI primitives](/architecture/ui-primitives.md), [Config](/api/config.md), [Testing](/runbooks/testing.md). The gstreamer widget case reads the player's widget as the view's box's child (the box came with the maximum size, 58cef98). `VideoManagerTest` 6 and 1 skipped (Linux only), `VideoTest` 25, NTS and ZTS.
* **Fix**: the `gstreamer` driver's video played on in a hidden container (a drawer slid away): a playbin plays whether or not anything shows it. The player pauses when its widget is unmapped, which GTK does to everything inside a container it hides. `VideoTest`'s hide and removal cases on NTS and ZTS.
* **Update**: `GtkVideo` shows a maximum size: its own box around the player's widget, GTK's constraint layout and a guide capped at the maximum (as `GtkImage`), FILL read as START on a capped axis so GTK does not hand it the whole room; the box keeps its own expand. `VideoTest`'s three size cases on NTS and ZTS.
* **Fix**: the `gstreamer` driver's slider fell back while dragged (jovian/venusian-gstreamer e4377a8: `position()` is the seek's target until the seek is done); its view no longer takes its inner widgets' expand. `VideoTest` 20 on NTS and ZTS.
* **Fix**: the `gstreamer` driver's video took its media's size (a `GtkPicture` measures as its paintable, so a 160 x 120 clip 400 wide made the view 300 high past its 120): the picture is now an overlay child, which `GtkOverlay` does not measure, and the view takes the size the layout gives it. `VideoTest` 19 on NTS and ZTS.
* **Update**: [Video](/design/video.md) built: `GtkVideoManager` (`gtk.video.driver`, `gtk.video.position_interval`), the `gtk` driver (today's empty box, `supported()` false) and the `gstreamer` driver (jovian/venusian-gstreamer 9af2415, `gtk4paintablesink` into a `GtkPicture`, the bus fd by `g_unix_fd_add`, a bar of GTK's icons), `GtkAdapterDriver::video()`, `GtkWindow::adapter()`; on ext-gtk 68daef8 (`GObject::fromPointer`) and ext-gstreamer 6502f99 (`gst_bus_get_pollfd`, `gst_message_parse_buffering`). [UI primitives](/architecture/ui-primitives.md), [Config](/api/config.md), [Testing](/runbooks/testing.md). `VideoTest` 18 and `VideoManagerTest` 5 on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `GtkVideo` for topside's `TKVideo` (topside adb4852), an empty box with `supported()` false (Homebrew's gtk4 has no media backend; the GtkVideo path is planned for Linux). `ViewResizedTest` lets the window finish opening before it plays a resize from the window system: on macOS a frame change while the window is still opening is undone when the opening ends (a resize in the first 0.4 s comes back about 0.1 s later; one at 0.5 s holds). Pest 94 (1 skipped) on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a dropdown's option icons and icon-only face (topside 1a701c6), through the drop-down's list-item factories (ext-gtk `GtkDropDown::setFactory`, `setListFactory`, `GtkImage::setFromIconName`); icon-only flattens its button with the theme's `flat` class. Windowless 31, Integration 62 on NTS and ZTS.

## 2026-11-26

* **Update**: [UI primitives](/architecture/ui-primitives.md), [Window](/architecture/window.md): a view reports its size, a window asks where to save, and Flow wraps (topside 9ca0235). `applyWatchSize()` in `GtkNative` registers the primitive with its `GtkWindow` (a `WeakMap`), whose `settle()` calls each one's `settled()`. `showSave()` / `closeSave()` on `GtkFileDialog::save()` with a `GCancellable`. `GtkFlow` on `GtkFlowBox` (ext-gtk 0f2f6d0) in a `GtkBox`: a flow box that fills its width shares each line's width out evenly and lines the columns up, so it is start-aligned in the box. `tests/Integration/ViewResizedTest.php` (4 cases), `SaveTest.php` (5), `FlowTest.php` (8); Pest 87 (1 skipped) on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `GtkImage` decodes a file once, checking the picture's own paintable; a refused file keeps the picture before. `tests/Integration/ImageFileTest.php` (2 cases); Integration 40 pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a label truncates (topside dd88b89): Pango's ellipsis at the end, wrap off while it does. `tests/Integration/LabelTruncateTest.php` (3 cases); Integration 38 and Windowless 31 pass on 8.4 NTS and ZTS.
* **Update**: [Menu bar](/architecture/menu-bar.md): `StandardKind::PASTE_AND_MATCH_STYLE` runs `clipboard.paste`. [Session](/architecture/session.md): `applyColorScheme()` sets `gtk-application-prefer-dark-theme`; GTK has no way to relabel macOS's "Preferences". [UI primitives](/architecture/ui-primitives.md): a button's file icon measures the same as a named icon (`ButtonIconSizeTest`).
* **Update**: [UI primitives](/architecture/ui-primitives.md): `GtkImage` shows a maximum size through ext-gtk's constraint layout and guide (ext-gtk b5e59c8); the cap shrinks a picture and never enlarges it. `tests/Integration/ImageMaxSizeTest.php` (4 cases: own size, 84 px capped at 22 with its row laid out round it, 96 over 84 stays 84, a new file and a cleared maximum). Pest 62 (1 skipped) on 8.4 NTS and ZTS. Seen in stargazer2's settings: 38 pt rows, 22 pt icons, a 96 pt cog, as on AppKit.

* **Update**: [UI primitives](/architecture/ui-primitives.md): `GtkScrollView` reports scrolling from its adjustments' `value-changed`, the position from each one's value, page size and upper end. `tests/Integration/ScrollViewWatchTest.php` (3 cases) on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md), [Window](/architecture/window.md): `ButtonStyle::HELP` drawn as DEFAULT (GTK has no help button); `openUrl()` through `GtkUriLauncher`. Pest 55 (1 skipped) on 8.4 NTS and ZTS.

## 2026-11-25

* **Update**: [Window](/architecture/window.md): alerts (topside 85ef6af), `GtkAlertDialog::choose()`; closing with one open finishes the cancelled choose before the window goes. `tests/Integration/AlertTest.php` (3 cases) on 8.4 NTS and ZTS.
* **Fix**: [UI primitives](/architecture/ui-primitives.md): `GtkScrollView` scrolls over its child's natural size along the axes it scrolls (`vscroll-policy` / `hscroll-policy` GTK_SCROLL_NATURAL on its viewport), the minimum across the others: at GtkScrollable's default (minimum) a fitted picture, whose minimum height is 0, got no height under a wrapping label (measured 158 of 613 in a probe, 0 in a page). Pest 52 (1 skipped) on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `GtkWebView` on topside's `TKWebView` (c0bb08a), an empty box with `supported()` false (GTK 4 has no web view here; WebKitGTK bindings in ext-gtk are planned for Linux), so loads post `WebViewFailed`; button padding as CSS padding on the button. Real-window checks pass; Pest 52 pass (1 skipped: macOS declined activation) on 8.4 NTS and ZTS, the 4 new integration tests among them.

* **Update**: [UI primitives](/architecture/ui-primitives.md): homogeneous columns and rows (topside 2b5ee38) as GtkBox's own homogeneous; ext-gtk already bound it. 11 real-window checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `playAppear()` on a primitive just built visible (topside a3245fd) plays MOVE_RIGHT from off-screen right with no adapter change; checked against the hidden-then-shown toggle. 9 real-window checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): label runs as Pango markup and a button's trailing icon (topside b83f741); a maximum size stays unshown (no ceiling in GTK 4.24: no property, no CSS `max-width`, no libadwaita). 13 real-window checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a move follows topside's `curve()` (81fdf27) as `cubic-bezier()`: easeOutQuint in, easeInQuint out. A 1 s move is 0.83 of the way at 0.3 s and closes mirrored. FADE and SLIDE unchanged. 8 real-window checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): clickable groups on topside's `setClickable()` (22f5126), a `GtkGestureClick` in the bubble phase that controls inside cancel; MOVE_RIGHT, MOVE_LEFT, MOVE_TOP and MOVE_BOTTOM as a CSS translate by the widget's own size, no fade, eased out in and in out. FADE and SLIDE unchanged. 26 real-window checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `GtkOverlay` on topside's `TKOverlay` (c6a57e2) in the primitive map: a GtkOverlay with an empty main box, children as overlays, fill-both children unmeasured (ext-gtk ae93bd9), fill as FILL align inside it, reorder by re-adding. Per-corner radius as one four-value `border-radius`; clip as GTK's overflow; an image's radius rounds its picture. 35 real-window checks pass on 8.4 NTS and ZTS, pixels included.

## 2026-11-24

* **Update**: [UI primitives](/architecture/ui-primitives.md): a maximum length that cuts the text input's value (length after value, or value after length) sets the value to the cut text through topside's `cutTo()` (9d9e6f1), posting nothing. 5 real-window checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): topside's new UI settings on GTK, a Settings section: padding per side (column, row, grid, tab page) and live; margin, cursor, tooltip and border on every primitive; button style, font, colour, alignment, icon and DEFAULT role; text input search, borderless, read-only, maximum length, and Return reaching the default button; link colour. CANCEL is not shown (no native cancel button for a GtkWindow). 58 real-window checks pass on 8.4 NTS and ZTS; Pest 29 windowless and 20 integration pass on both.
* **Version**: 0.11.2 in composer.json, with ext-gtk `^0.11.2`; venusian/framework and venusian/topside required at `^0.11.0`, and the `../../venusian/*` path repository dropped.
* **CI**: `.github/workflows/tests.yml` runs the whole suite on ubuntu-24.04 and macos-15, PHP 8.4 and 8.5, NTS and ZTS, with ext-gtk (and ext-appkit on macOS) built from their `0.11.x` branches and venusian/topside resolved from its `0.11.x` checkout. Linux runs it under `xvfb-run` in a `dbus-run-session`.
* **README**: house style (badges, about, learning, AI note, contributing, conduct, security, license); the reference lives in the docs guides.

## 2026-11-22

* **Creation**: [Menu bar](/architecture/menu-bar.md): `GtkMenuBar` on topside's `TKMenuBar`, with GTK's own API only. [Window](/architecture/window.md) reports activation to topside's menus and takes a bar above its content (Linux); [Testing](/runbooks/testing.md) gains the Windowless suite. 29 windowless checks pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): list, collection and tree on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): table and text area on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): scroll view, tab view, split view and grid on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): separator, progress bar, spinner, slider, toggle button, segmented control and image on Topside's TK classes, in the primitive map.

## 2026-11-21

* **Update**: [UI primitives](/architecture/ui-primitives.md): text input, combo box, date picker and link on Topside's TK classes; text styling moved from the label to `GtkText`. 30 real-window checks pass.
* **Update**: [UI primitives](/architecture/ui-primitives.md): check box, switch and dropdown on Topside's `TKCheckbox`, `TKToggle`, `TKDropdown`, in the primitive map. 11 real-window checks pass.
* **Creation**: [UI primitives](/architecture/ui-primitives.md): column, row, fixed, label and button on Topside's TK classes; the driver declares the primitive map and the window mounts the content column. 35 real-window harness checks pass. Commit 3ba4418.
* **Update**: [Session](/architecture/session.md) rewritten for the Surface toolkit layer: `Gtk` (the Toolkit), `GtkSession`, `GtkAdapterDriver` replace `GTKSession` and `GTKBridgeDriver`; the window list and after-pump settle are Topside's. Commit `0806316`.
* **Creation**: [Window](/architecture/window.md): `GtkWindow` on Topside's `ToolkitWindow` lifecycle (close-request, activation, scale; size compared in `settle()`). Checked in topside-dev: open, resize from code, confirm-close and `close()` post the right mail.
* **Update**: [Config](/api/config.md): keys are now `gtk.application_id`, `gtk.unique_primary_instance`, `gtk.loop_drain_limit`; the provider is on `ToolkitAdapterServiceProvider` and builds no driver until `toolkits.default` asks for `gtk`.
* **Deprecation**: [Windows and menus](/architecture/windows-and-menus.md), [Primitives](/architecture/primitives.md) and [Input](/architecture/input.md) describe code now under `deprecated/` and `deprecated2/`; kept for history.
* Not reviewed: [Testing](/runbooks/testing.md) still describes the bridge-era helpers; `tests/Pest.php` builds the new driver, and the suite was not run.

## 2026-11-19

* The native handle lends the `GtkOverlay` itself, not its address (Topside `70610dc`). [primitives](architecture/primitives.md)
* `GTKCanvas` offers a native handle, kind `gtk.overlay`, the address of its `GtkOverlay`. `nativeSurface()` is gone. Checked in a hidden window: the address is that overlay. [primitives](architecture/primitives.md)

## 2026-11-10

* [Primitives](architecture/primitives.md): `mintWebView` refuses with `WindowException` (no WebKitGTK binding; none for GTK 4 on macOS). `tests/Primitives/VideoTest.php`: 2 passed, 1 skipped.
* [Primitives](architecture/primitives.md): collection cells show `CollectionItem::$icons` on dark discs over the top-right corner, left of the action button. `tests/Primitives/ItemViewsTest.php`: 6 passed.
* [Primitives](architecture/primitives.md): collection view clears the hover selection when the pointer leaves the grid (single-click activation selects the hovered cell and GTK kept it). `tests/Primitives/ItemViewsTest.php`: 5 passed.
* [Primitives](architecture/primitives.md): collection view clears its selection after an activation. `tests/Primitives/ItemViewsTest.php`: 4 passed.
* [Primitives](architecture/primitives.md): segmented control, collection view and list view (`GTKSegmentedControl`, `GTKCollectionView`, `GTKListView`, model and scrolling in `Concerns/GTKItemView`). `tests/Primitives/ItemViewsTest.php` (3 passed, no window shown; GTK sets cells up only when mapped, so cell contents wait for a shown-window run).

## 2026-11-04

* Native text: `GTKFonts` (`Primitives/Concerns`) turns a FontSpec into the Pango description the widget's CSS gives it (family or Monospace, italic, weight name, px size) and measures it; the driver's `fontMetrics()` reads through one never-shown GtkLabel's Pango context, made after the session connects (a spec with no family measures fontconfig's default sans). CSS `font-style: italic`. Text areas: one cached tag per flag (`weight` 700, `style` italic, `underline` single, `strikethrough`), cleared with the run tags; a one-stop PangoTabArray at columns × the font's character width, re-set on a font change; `justification`. Inputs: `xalign`. Buttons: the child (label or image box) at `halign` start, centre or end, re-applied when the label or image replaces it.

## 2026-10-28

* **Version**: 0.11.0 with the Venusian 0.11 ecosystem: `dev-main` → `0.11.x-dev`, `version` 0.11.0, its extensions, `venusian-surface/*`, `venusian-voyager/*` and the jovian siblings at `^0.11.0`, PHP `~8.4.27||^8.5.12`, homepage `0.11.x`. No API change. 415 passed, 10 skipped on Homebrew PHP 8.4 NTS and ZTS (timing-sensitive Tree and Session rows vary run to run); 413 passed, 13 skipped, 1 failed on the Pi (8.4 ZTS).
* **Open — Pi resize**: on the Pi (Wayland) `SplitTabsTest` "posts nothing when a window resizes" fails every run: `setDefaultSize(900, 400)` on a shown window does not grow the split past 600.

## 2026-10-27

* Services: `GTKComposedAlert` for an alert with a style, a suppression box or a title (GtkWindow, transient and modal; icon, labels, check button, buttons; Return, Esc and close); `supports()` gives `AlertTitle`, not `ShowHidden`; file dialog filters as `GtkFileFilter`s in a `GListStore`; `GTKClipboard` reads text async, `hasText()` from the formats, `ClipboardChanged` from the `changed` signal. Needs ext-gtk's GtkImage, GtkFileFilter, GListStore, file dialog filters, clipboard text reads and GdkContentFormats. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-26

* Canvas keys: `GTKCanvasKeys` replaces the canvas's Tab controller: a capture-phase key controller posts `KeyPressed`, `EditCommanded` (a platform-split table: Ctrl chords on Linux, Cmd and Option on macOS) and `KeyReleased`, and feeds a `GtkIMMulticontext` whose `commit` posts `TextCommitted`; a focused canvas takes every key. `GTKCanvas::tabKeys()` became `keys()`. [windows and menus](architecture/windows-and-menus.md)
* A focusable canvas is one Tab stop: only its shown child is focusable (`focusWidget()`), not the box. Canvas releases post only after their press; a lone modifier's press carries its modifier and its release does not. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-24

* By-eye fix (C13): on macOS a window's bar showed no toggle or radio marks: its items named `win` actions, and GTK's macOS exporter reads states through the application's actions only. Bars on macOS now name `app` actions, held in the application while shown ([windows and menus](architecture/windows-and-menus.md), Scope).
* By-eye fix (C13): a relabel in the macOS app bar replaced the wrong item (Unimportant gave way to Show Line Numbers, Hide stayed): GTK's exporter applies a model change by index into the native menu, and macOS puts Show Tab Bar, Show All Tabs and a separator atop a View menu. A relabel of the shown bar now sets the menubar again, so GTK builds the native menu anew.

## 2026-10-23

* By-eye fixes (C11): a combo's options list sizes itself again when its popover shows (`GTKCompletionList::fit()`): a list view not in a window measures its rows short, and the list showed two of three options. Focus on a combo's options button is the combo's: `GTKFocus` maps each primitive's native as well as its focus widget; it went to the combo's group. `WindowFocused` posts only after the window was inactive at a pump's end: every popover open and close posted it on X11.
* Menus: radio items in the bar (a string action per item, its state the group's chosen id, the item's target its own id; `change-state` sets the group from `MenuStates` and posts `MenuRadioChosen` for another item), relabel (GMenu items are immutable: the node's item is replaced at its recorded section and index, `place()`, with the same action, target and submenu; a top-level folder's sensitivity applied again), `setRadio()` / `radio()` / `setItemLabel()` / `itemLabel()` on the window and the driver's default bar; `GTKMenuBar` takes a `MenuStates` to share, so the default bar keeps the driver's states with no replay. `GTKContextMenu` takes boolean and string stateful actions in `ctx` and an owner told the user's choices, so the next open shows them; `GTKPrimitive::applyPopupMenu()` ends an owned canvas press and opens the menu over the window's content at the point plus the bounds origin, returning at once (`openPopup()` while it shows); removal pops it down. `GTKTabView` inserts with `GtkNotebook::insertPage`. [primitives](architecture/primitives.md)
* Canvas scrolling: `GTKScrollBar` (a `GtkScrollbar` over a `GtkAdjustment` written whole with `configure()`; the user's `value-changed` posts `ScrollChanged` latest-wins; a capture-phase scroll controller moves `step` per wheel line, a precise wheel a line per 10 points, since GtkRange scrolls by its own amount), hover in `GTKCanvasPointer` (an unpressed motion posts `CanvasMoved` latest-wins and `CanvasEntered` / `CanvasLeft` as the watching canvas under the pointer changes; the window's leave posts `CanvasLeft`; nothing during an owned press; a release away posts `CanvasLeft` after `CanvasReleased`; the canvas's pending move flushed before its exit), wheel phases (the canvas's scroll controller is kinetic: `scroll-begin` → BEGAN then CHANGED, `scroll-end` → ENDED with no movement, no begin → NONE), `GTKCanvasCoast` (`decelerate` px/ms decaying exp(−t / 325 ms), ticked at each session pump into MOMENTUM, then one MOMENTUM_ENDED; a gesture or a press ends it, removal ends it silently), `WindowScaleChanged` from `notify::scale-factor` and the surface's `notify::scale`; `nativeScale()` reads `GdkSurface::getScale()`. [primitives](architecture/primitives.md)
* Path bar and toolbar: `GTKComboBox` (a linked box of a `GtkEntry` and a `GtkMenuButton` whose popover lists the options; completions in `GTKCompletionList`, a non-autohiding popover under the entry, at most eight rows tall; Up, Down, Return and Escape through a capture-phase key controller on the entry; focus leaving the entry hides them), button images (`GTKButtonImage`: a Framebuffer's RGBA8 as a `GdkMemoryTexture` in a `GtkPicture`, in a box with the label) and `has-frame` on push and toggle buttons, `GTKMenuButton` (a `GtkMenuButton` over the GMenu and "ctx" actions `GTKContextMenu` builds). Found: a picture's natural size is its texture's pixel size and a size request only raises a minimum, so the picture sits in a `GtkScrolledWindow` with external scrolling sized in points. `GTKContextMenu` exposes `model()` and `actions()`; its popover is made on first use. [primitives](architecture/primitives.md)
* Review fixes (C9): hiding or removing the focused primitive or a container holding it posts no focus mail (`GTKPrimitive::movingFocusOff`, `GTKFocus::within`: GTK's next-frame focus move made at once inside `quietly()`); a canvas that stops being focusable lets go; `setInitialFocus()` refuses another window's primitive. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-22

* By-eye fixes (C9): a focusable canvas is a Tab stop (its shown child, the picture or a lent GL area, is focusable too: a GtkBox moves Tab focus only among its children); a modifier pressed alone posts no WindowKeyPressed, as AppKit sends none; a text input posts TextChanged only when its text differs (GTK on macOS emits changed twice per typed character).
* Hide and disable of the focused widget post no focus mail: they run quietly, and a hide makes GTK's next-frame focus move at once (`childFocus(TAB_FORWARD)` on the window, else no focus). [windows and menus](architecture/windows-and-menus.md)
* Focus and window keys: `focus()` / `hasFocus()` on every primitive through `focusWidget()`, `focused()` / `setInitialFocus()` on the window, focus mail from `notify::focus-widget` (`GTKFocus`), focusable canvases (click and Tab controllers), `WindowKeyPressed` from a bubble-phase key controller (`GTKWindowKeys`). Found: GTK focuses the first focusable widget when a window shows, so `present()` moves focus quietly. [windows and menus](architecture/windows-and-menus.md)
* Dialogs, clipboard and desktop: `GTKDialogs` (`GtkAlertDialog` made with `g_object_new_with_properties`, so the message is never a printf format; `GtkFileDialog` open, open-multiple, select-folder, save; a `GCancellable` per request, cancelled by the parent's close), `GTKClipboard` (`GdkClipboard::setText`), `GTKDesktop` (`GtkFileLauncher`). A window with an open dialog keeps the window manager's close. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-20

* Modal children, close veto and button roles: window groups per top-level window, transient modal children, `confirmClose()` through close-request, `GTKButtonKeys` (capture-phase shortcut controller), the default bar blocked while a child is active (macOS). Found: GTK keeps a destroyed default widget as the window's default, and reading it crashed; the driver clears it first. [windows and menus](architecture/windows-and-menus.md)
* Menu enabled state and accelerators: folder items name their own actions, `setItemEnabled()` on bars, windows and the driver's default bar, top-level bar entries set by hand, `accelerator()` from `Accelerator` with GDK key names (punctuation hotkeys installed nothing before). [windows and menus](architecture/windows-and-menus.md)
* A first move under a point from the press is the press itself, not a `CanvasDragged`: on X11 (gaming PC) every click posted a drag, the press in fractions of a pixel and the motion after it in whole pixels. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-19

* Canvas pointer and wheel: `GTKCanvasPointer` per window, a capture-phase `GtkEventControllerLegacy` built after `GTKRightClicks` (GTK runs the newest controller first), posting `CanvasPressed`, `CanvasDragged` and `CanvasReleased` with one press owned at a time and clicks counted from `gtk-double-click-time` / `gtk-double-click-distance`; `GTKRightClicks` interrupts an owned press right after `popupAt`, so a menu opening releases it at the press point. The wheel is each canvas's own `GtkEventControllerScroll(BOTH_AXES)`: `GTKCanvas::wheeled()` posts `CanvasWheeled` and handles the event, keeping it from an enclosing scroll view. `GTKCanvasClicks::canvasAt()` and `canvasPoint()` are public static, shared with the pointer. [windows and menus](architecture/windows-and-menus.md), [primitives](architecture/primitives.md)

* Removed primitives are freed. The Mac text keys controller on the text input and text area held a callable capturing the primitive, a cycle through the widget that PHP's collector cannot see; it now reaches the primitive through a WeakReference. `FreedTest` builds, removes and collects every kind (video where GTK has a media backend).

## 2026-10-18

* GTKTree: a GtkColumnView over a GtkTreeListModel of node-id string lists, a GtkTreeExpander in the first column, and cell colours from one CSS provider per tree. NodeSelected, NodeExpanded and NodeActivated post only for user actions; the rows GTK tears down under a collapsed node post nothing. Requires ext-gtk ^0.10.3 and Surface contracts and windows ^0.10.3.

* GTKSplitView: one GtkPaned slot per pane, placed once (no rebuild on add or remove, so focus, realized views and dividers stay), slot and tail visibility synced so trailing hidden panes leave no handle, dividers measured from each slot's paned position, positions set while unmapped land on map, SplitMoved only for a press inside a handle's rectangle (mouse or touch) with no code move meanwhile. GTKTabView: no TabSelected when GTK switches away from a hidden page.
* GTKSplitView (GtkBox over a chain of GtkPaneds, equal first layout, positions as fractions placed against each paned's laid-out start until within a pixel, SplitMoved at the release around a handle drag from a capture-phase legacy controller) and GTKTabView (GtkNotebook, TabSelected for user switches); venusian-surface contracts and windows ^0.10.2, which carry TKSplitView and TKTabView. 0.10.5.

## 2026-10-14

* GTKTextArea: read-only, wrap, monospace (CSS), tag line backgrounds and range colours, line selection, adjustment scroll position and ViewScrolled. Hooks that change something GTK lays out hold ViewScrolled, and any scroll asked for meanwhile, until the adjustments settle or 500 ms pass; a user scroll inside the settle posts once at its end. Requires ext-gtk 0.10.2.

## 2026-10-10

* GTKLink: TKLink over GtkLinkButton (toolkit links).
* Edit menu: edit roles run GTK's own actions on the focused widget, no accelerator; `GTKMacTextKeys` gives text inputs and areas the Mac navigation and deletion keys on macOS.

## 2026-10-09

* Canvas clicks: `GTKCanvasClicks` posts `view.clicked` with the point for a press and release on a canvas. [windows and menus](architecture/windows-and-menus.md)
* Context menus: `GTKContextMenu`, a `GtkPopoverMenu` opened by `GTKRightClicks` for the primitive or nearest group with a menu; items post `MenuActivated`. Requires the ext-gtk popover bindings. [windows and menus](architecture/windows-and-menus.md)
* The session sets GLib's program name to `app.id` before `GtkApplication` starts, so X11 `WM_CLASS` is the app id and docks match the window to its `.desktop` file. Requires ext-gtk 0.10.1. [session](architecture/session.md)
* Right-click mail: `GTKRightClicks` posts `view.right-clicked` / `window.right-clicked` for the right button, Ctrl-click on macOS and a touchscreen long press. [windows and menus](architecture/windows-and-menus.md)
* HumanInput's `gtk` input engine: `GTKInputEngine`, `SeenEvent`, `SeenKind`; the provider registers it when HumanInput is bound. Requires `venusian-surface/human-input`. [input](architecture/input.md)
* gtk engine on macOS: VoidSymbol presses dropped; modifiers from key events with the event's own key; natural scrolling undone on GTK 4.20+. [input](architecture/input.md)
* gtk engine: each window's input method makes the display's first use of GTK's Wayland text-input and waits its round trip (`GdkDisplay::sync`) before any focus, so a context let go before the main loop runs no longer leaves GTK 4.18 focused on a freed context. [input](architecture/input.md)
* gtk engine: buttons from raw events (legacy controller), text from a per-window input method, points in the content area. [input](architecture/input.md)
* The desktop identity is `config/app.php` `app.id`; `bridge.gtk.application_id` and the `org.venusian.Surface` default are gone, and connect throws without `app.id`. A packaged build names its `.desktop` file after the same id. [Config](api/config.md).

## 2026-10-08

* `GTKCanvas::applyPixels()` takes the damage list Surface now passes; the whole frame is still shown.

## 2026-10-06

* Dmabuf review fixes: the texture's destroy notify hands the export back, XBGR8888 import (opaque), the widget's own display, a format probe before offering the surface. [primitives](architecture/primitives.md)
* Canvas lends a dmabuf surface on Linux: the `vulkan` engine exports each frame, the canvas shows it as a `GdkDmabufTexture`. [primitives](architecture/primitives.md)
* Canvas lends a GL context: the native view is a `GtkBox` holding the picture or, while lent, a `GtkGLArea` whose render callback copies the `opengl` engine's frame. [primitives](architecture/primitives.md)

## 2026-10-04

* `GTKCanvas` pipes an ext-fb framebuffer: the texture is copied by address, and on GTK 4.16 or newer the next one is built with `GdkMemoryTextureBuilder` and an update region. [primitives](architecture/primitives.md)

## 2026-10-03

* `GTKCanvas`: the framebuffer a `TKCanvas` hands out, shown as a memory texture on a `GtkPicture`. [primitives](architecture/primitives.md)

## 2026-10-02

* [Primitives](architecture/primitives.md): scoped style targets, escaped font family, datepicker follows month/year navigation and refuses years outside 1-9999, table splices from the first changed row, watched views keyed by uuid; window resize polled ([windows and menus](architecture/windows-and-menus.md), [session](architecture/session.md)).
* New [primitives](architecture/primitives.md): factory, containers, all leaves, styling, sizes, watched allocations, mail rules. [Windows and menus](architecture/windows-and-menus.md): content area, primitive tree on close, WindowResized. [Session](architecture/session.md): watched sizes after each pump. [Testing](runbooks/testing.md): helpers, environment facts, fixtures.

## 2026-10-01

* Bundle created: [session](architecture/session.md), [windows and menus](architecture/windows-and-menus.md), [config](api/config.md), [testing](runbooks/testing.md).
