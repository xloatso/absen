import './bootstrap';
import { createIcons, Logs, LayoutDashboard, CalendarCheck2, NotebookPen, UserRound, Bell, LogOut, Menu, ChevronRight, ArrowRight, ShieldCheck, CircleCheck, CircleAlert, Inbox, Plus, Download, Search, Clock3, LogIn, FileText, Filter, Settings2, ArrowLeft, RefreshCw, Send, Save, Check, X, Pencil, Trash2, House, Camera, KeyRound, RotateCcw, ClipboardList, BookOpen, ExternalLink, Play, TrendingUp } from 'lucide';
createIcons({icons:{Logs,LayoutDashboard,CalendarCheck2,NotebookPen,UserRound,Bell,LogOut,Menu,ChevronRight,ArrowRight,ShieldCheck,CircleCheck,CircleAlert,Inbox,Plus,Download,Search,Clock3,LogIn,FileText,Filter,Settings2,ArrowLeft,RefreshCw,Send,Save,Check,X,Pencil,Trash2,House,Camera,KeyRound,RotateCcw,ClipboardList,BookOpen,ExternalLink,Play,TrendingUp}});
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

// Camera capture for Clock-In / Clock-Out. Uses the browser MediaDevices API only; the JPEG is
// attached to the normal form so CSRF, validation and server-side timestamps stay unchanged.
const cameraMessages = {
    NotAllowedError: 'Akses kamera ditolak. Aktifkan izin kamera di pengaturan browser lalu coba lagi.',
    SecurityError: 'Akses kamera ditolak. Aktifkan izin kamera di pengaturan browser lalu coba lagi.',
    NotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
    NotReadableError: 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
    OverconstrainedError: 'Kamera pada perangkat ini tidak mendukung pengaturan yang diminta.',
};
document.querySelectorAll('[data-camera-form]').forEach(form => {
    const panel = form.querySelector('[data-camera-panel]');
    const input = form.querySelector('[data-camera-input]');
    const openButton = form.querySelector('[data-camera-open]');
    if (!panel || !input || !openButton) return;
    const video = panel.querySelector('video');
    const preview = panel.querySelector('img');
    const message = panel.querySelector('[data-camera-message]');
    const capture = panel.querySelector('[data-camera-capture]');
    const retake = panel.querySelector('[data-camera-retake]');
    const send = panel.querySelector('[data-camera-send]');
    const cancel = panel.querySelector('[data-camera-cancel]');
    const locationStatus = panel.querySelector('[data-gps-status]');
    const hint = locationStatus.textContent;
    let version = 0;
    const clearPhoto = () => {
        version++;
        input.value = '';
        preview.removeAttribute('src');
        locationStatus.textContent = hint;
        form.querySelectorAll('[data-gps-value]').forEach(field => field.remove());
    };
    const locate = () => new Promise(resolve => {
        if (!navigator.geolocation) return resolve(null);
        const timer = setTimeout(() => resolve(null), 12000);
        const done = position => { clearTimeout(timer); resolve(position?.coords ?? null); };
        navigator.geolocation.getCurrentPosition(done, () => done(null), {
            enableHighAccuracy: true, maximumAge: 0, timeout: 10000,
        });
    }).catch(() => null);
    let stream = null;
    const stop = () => { stream?.getTracks().forEach(track => track.stop()); stream = null; video.srcObject = null; };
    const setState = state => {
        panel.hidden = state === 'idle';
        openButton.hidden = state !== 'idle';
        video.hidden = state !== 'live';
        preview.hidden = !['locating', 'captured'].includes(state);
        capture.hidden = state !== 'live';
        retake.hidden = state !== 'captured' && state !== 'error';
        send.hidden = state !== 'captured';
    };
    const showMessage = text => { message.textContent = text; message.hidden = !text; };
    const start = async () => {
        showMessage(''); clearPhoto();
        const attempt = version;
        setState('opening');
        if (!navigator.mediaDevices?.getUserMedia) {
            setState('error'); showMessage('Browser ini tidak mendukung kamera. Gunakan browser terbaru melalui HTTPS.'); return;
        }
        try {
            const camera = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
            if (attempt !== version) { camera.getTracks().forEach(track => track.stop()); return; }
            stream = camera;
            video.srcObject = stream;
            await video.play().catch(() => {});
            if (attempt !== version) return;
            setState('live'); capture.focus();
        } catch (error) {
            if (attempt !== version) return;
            stop(); setState('error'); showMessage(cameraMessages[error.name] ?? 'Kamera tidak dapat dibuka. Coba lagi.');
        }
    };
    openButton.addEventListener('click', start);
    retake.addEventListener('click', start);
    cancel.addEventListener('click', () => { stop(); clearPhoto(); showMessage(''); setState('idle'); openButton.focus(); });
    capture.addEventListener('click', () => {
        const sourceWidth = video.videoWidth || 640;
        const sourceHeight = video.videoHeight || 480;
        const scale = Math.min(1, 640 / sourceWidth);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(sourceWidth * scale); canvas.height = Math.round(sourceHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        const attempt = ++version;
        const position = locate();
        preview.src = canvas.toDataURL('image/jpeg', 0.85);
        stop();
        setState('locating');
        locationStatus.textContent = 'Mencari lokasi saat foto diambil...';
        canvas.toBlob(async blob => {
            const coords = await position;
            if (attempt !== version) return;
            if (!blob) { setState('error'); showMessage('Foto gagal diambil. Coba lagi.'); return; }
            if (!coords) {
                // GPS is mandatory: without coordinates the photo is never attached to the form.
                input.value = '';
                locationStatus.textContent = hint;
                setState('error');
                showMessage('Lokasi (GPS) tidak tersedia, foto tidak dapat dikirim. Aktifkan GPS dan izinkan akses lokasi di browser, lalu tekan Ulangi.');
                return;
            }
            for (const key of ['latitude', 'longitude', 'accuracy']) {
                const field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'gps[' + key + ']';
                field.value = String(coords[key]);
                field.dataset.gpsValue = '';
                form.append(field);
            }
            locationStatus.textContent = 'GPS ' + coords.latitude.toFixed(5) + ', ' + coords.longitude.toFixed(5)
                + ' | Akurasi ' + Math.ceil(coords.accuracy) + ' m. Waktu WIB dicetak saat dikirim.';
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
            input.files = transfer.files;
            setState('captured'); showMessage(''); send.focus();
        }, 'image/jpeg', 0.85);
    });
    window.addEventListener('pagehide', () => { stop(); clearPhoto(); setState('idle'); });
    setState('idle');
});
