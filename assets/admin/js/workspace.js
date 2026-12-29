/* Accessible, independent responsive navigation for authenticated admin only. */
(function () {
  'use strict';
  var body = document.body;
  var nav = document.getElementById('tap-admin-nav');
  var toggle = document.getElementById('tap-nav-toggle');
  var close = document.getElementById('tap-nav-close');
  var backdrop = document.getElementById('tap-nav-backdrop');
  var main = document.getElementById('tap-main');
  if (!body.classList.contains('tap-admin') || !nav || !toggle || !backdrop || !main) return;
  var mobile = window.matchMedia('(max-width: 991px)');
  var desktopCollapsed = false;
  try { desktopCollapsed = localStorage.getItem('tap-admin-sidebar-collapsed') === '1'; } catch(e) {}
  var opened = false;
  var previousMainInert = false;
  var focusable = function () {
    return Array.from(nav.querySelectorAll('a[href],button:not([disabled]),summary')).filter(function (e) {
      return e.getClientRects().length > 0 && !e.closest('details:not([open]) .tap-nav-children');
    });
  };
  function setExpanded() {
    var visible = mobile.matches ? opened : !desktopCollapsed;
    toggle.setAttribute('aria-expanded',String(visible));
    toggle.setAttribute('aria-label',visible?'Close navigation':'Open navigation');
    nav.inert = !visible;
    if (visible) nav.removeAttribute('aria-hidden'); else nav.setAttribute('aria-hidden','true');
    body.classList.toggle('tap-nav-collapsed',!mobile.matches && desktopCollapsed);
    body.classList.toggle('tap-nav-open',mobile.matches && opened);
    backdrop.hidden=!(mobile.matches && opened);
    main.inert = (mobile.matches && opened) || previousMainInert;
  }
  function closeMobile(restore) {
    if (!opened) return;
    opened=false;
    setExpanded();
    if (restore) toggle.focus();
  }
  body.classList.add('tap-nav-enhanced');
  previousMainInert = main.inert;
  setExpanded();
  toggle.addEventListener('click',function () {
    if (mobile.matches) {
      if (opened) closeMobile(true);
      else { opened=true;setExpanded();(close||focusable()[0]||nav).focus(); }
    } else {
      desktopCollapsed=!desktopCollapsed;
      try { localStorage.setItem('tap-admin-sidebar-collapsed',desktopCollapsed?'1':'0'); } catch(e) {}
      setExpanded();
    }
  });
  if (close) close.addEventListener('click',function(){closeMobile(true);});
  backdrop.addEventListener('click',function(){closeMobile(true);});
  nav.addEventListener('click',function(e){if(mobile.matches&&e.target.closest('a[href]')) closeMobile(false);});
  document.addEventListener('keydown',function(e){
    if(!mobile.matches||!opened)return;
    if(e.key==='Escape'){e.preventDefault();closeMobile(true);return;}
    if(e.key!=='Tab')return;
    var list=focusable(),first=list[0],last=list[list.length-1];
    if(!first)return;
    if(e.shiftKey && (document.activeElement===first||!nav.contains(document.activeElement))){e.preventDefault();last.focus();}
    else if(!e.shiftKey && (document.activeElement===last||!nav.contains(document.activeElement))){e.preventDefault();first.focus();}
  });
  function breakpoint(){var was=opened;opened=false;setExpanded();if(was&&mobile.matches)toggle.focus();}
  if(mobile.addEventListener)mobile.addEventListener('change',breakpoint);else mobile.addListener(breakpoint);

  // Existing table wrappers stay horizontally scrollable and keyboard accessible.
  main.querySelectorAll('.table-responsive').forEach(function(el){
    if(!el.hasAttribute('tabindex'))el.tabIndex=0;
    if(!el.hasAttribute('role'))el.setAttribute('role','region');
    if(!el.hasAttribute('aria-label'))el.setAttribute('aria-label','Scrollable data table');
  });
})();
