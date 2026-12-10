import './bootstrap';
import { createIcons, Logs, LayoutDashboard, CalendarCheck2, NotebookPen, UserRound, Bell, LogOut, Menu, ChevronRight, ArrowRight, ShieldCheck, CircleCheck, CircleAlert, Inbox, Plus, Download, Search, Clock3, LogIn, FileText, Filter, Settings2, ArrowLeft, RefreshCw, Send, Save, Check, X, Pencil, Trash2 } from 'lucide';
createIcons({icons:{Logs,LayoutDashboard,CalendarCheck2,NotebookPen,UserRound,Bell,LogOut,Menu,ChevronRight,ArrowRight,ShieldCheck,CircleCheck,CircleAlert,Inbox,Plus,Download,Search,Clock3,LogIn,FileText,Filter,Settings2,ArrowLeft,RefreshCw,Send,Save,Check,X,Pencil,Trash2}});
const toggle = document.querySelector('[data-mobile-menu-toggle]');
const sidebar = document.querySelector('.sidebar');
const overlay = document.querySelector('[data-mobile-overlay]');
function setMenu(open) {
    sidebar?.classList.toggle('open', open);
    overlay?.classList.toggle('visible', open);
    toggle?.setAttribute('aria-expanded', String(open));
    if (open) sidebar?.querySelector('a')?.focus();
    else toggle?.focus();
}
toggle?.addEventListener('click', () => setMenu(!sidebar?.classList.contains('open')));
overlay?.addEventListener('click', () => setMenu(false));
document.addEventListener('keydown', event => { if (event.key === 'Escape' && sidebar?.classList.contains('open')) setMenu(false); });
document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.togglePassword);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password'; button.textContent = show ? 'Tutup' : 'Lihat'; button.setAttribute('aria-pressed', String(show));
}));
document.querySelectorAll('[data-wib-clock],[data-wib-countdown]').forEach(element => {
    const start = Date.parse(element.dataset.serverTime);
    const started = performance.now();
    const deadline = Date.parse(element.dataset.deadline || '');
    const render = () => {
        const current = start + performance.now() - started;
        if (element.hasAttribute('data-wib-clock')) {
            element.textContent = new Intl.DateTimeFormat('en-GB', {timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).format(current);
        } else {
            const seconds = Math.max(0, Math.floor((deadline-current)/1000));
            element.textContent = seconds > 0 ? `${Math.floor(seconds/3600)} jam ${Math.floor(seconds%3600/60)} menit tersisa` : 'Batas hari ini berakhir. Muat ulang halaman.';
        }
    };
    render(); setInterval(render,1000);
});
document.querySelectorAll('form').forEach(form => form.addEventListener('submit', event => {
    if (form.dataset.submitting === 'true') { event.preventDefault(); return; }
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
    const button = event.submitter;
    if (!button || form.method.toLowerCase() === 'get') return;
    if (button.name) {
        const input = document.createElement('input'); input.type='hidden'; input.name=button.name; input.value=button.value; input.dataset.submitValue=''; form.append(input);
    }
    form.dataset.submitting='true'; form.setAttribute('aria-busy','true');
    button.dataset.originalHtml=button.innerHTML; button.innerHTML='Memproses...'; button.disabled=true; button.setAttribute('aria-busy','true');
}));
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-submitting]').forEach(form => {delete form.dataset.submitting;form.removeAttribute('aria-busy');});
    document.querySelectorAll('[data-original-html]').forEach(button => {button.innerHTML=button.dataset.originalHtml;delete button.dataset.originalHtml;button.disabled=false;button.removeAttribute('aria-busy');});
    document.querySelectorAll('[data-submit-value]').forEach(input => input.remove());
});
document.querySelector('[data-errors]')?.focus();
