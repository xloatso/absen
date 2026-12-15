import {test,expect} from '@playwright/test';
import fs from 'node:fs';
const auth=JSON.parse(fs.readFileSync('.vercel/e2e-auth.json','utf8'));
async function login(page,email=auth.email){await page.goto('/login');await page.getByLabel('Alamat email').fill(email);await page.getByLabel('Kata sandi',{exact:true}).fill(auth.password);await page.getByRole('button',{name:'Masuk',exact:true}).click();await expect(page.locator('h1')).toBeVisible();}
async function capture(page,label){
 const context=page.context();
 await context.grantPermissions(['camera','geolocation']);
 await context.setGeolocation({latitude:-6.2, longitude:106.8, accuracy:12});
 await page.getByRole('button',{name:label,exact:true}).click();
 const status=page.locator('[data-gps-status]:visible');
 await expect(status).toContainText('Lokasi (GPS) wajib aktif');
 await page.getByRole('button',{name:'Ambil foto'}).click();
 await expect(status).toContainText('GPS -6.20000, 106.80000 | Akurasi 12 m');
 if(label==='Clock-Out'){
  await context.setGeolocation(null);
  await page.getByRole('button',{name:'Ulangi'}).click();
  await page.getByRole('button',{name:'Ambil foto'}).click();
  await expect(page.locator('[data-camera-message]:visible')).toContainText('GPS) tidak tersedia',{timeout:15000});
  await expect(page.getByRole('button',{name:'Kirim '+label})).toBeHidden();
  await expect(page.locator('[data-gps-value]')).toHaveCount(0);
  await context.setGeolocation({latitude:-6.2, longitude:106.8, accuracy:12});
  await page.getByRole('button',{name:'Ulangi'}).click();
  await page.getByRole('button',{name:'Ambil foto'}).click();
  await expect(status).toContainText('GPS -6.20000, 106.80000');
 }
 await page.getByRole('button',{name:'Kirim '+label}).click();
 await expect(page.getByRole('button',{name:label,exact:true})).toBeDisabled();
}
async function fits(page){await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBeTruthy();}
test('mentor navigation, filters, pagination, exports and responsive views',async({page})=>{
 const errors=[];page.on('pageerror',e=>errors.push(e.message));await login(page);await expect(page.getByRole('heading',{name:'Dashboard'})).toBeVisible();await page.goto('/mentor/monitoring');
 await expect(page.getByRole('heading',{name:'Monitoring peserta'})).toBeVisible();await expect(page.locator('tbody tr')).toHaveCount(15);
 await page.goto('/mentor/monitoring?page=2');await expect(page.locator('tbody tr')).toHaveCount(3);
 await page.getByLabel('Cari peserta').fill('Peserta Pengujian 18');await page.getByRole('button',{name:'Tampilkan',exact:true}).click();await expect(page.locator('tbody tr')).toHaveCount(1);
 for(const format of ['CSV','PDF','Excel']){const downloading=page.waitForEvent('download');await page.getByRole('link',{name:format,exact:true}).click();expect((await downloading).suggestedFilename()).toBeTruthy();}
 await page.goto('/mentor/monitoring');
 for(const width of [1440,768,390]){await page.setViewportSize({width,height:960});await fits(page);await page.screenshot({path:`test-results/monitoring-${width}.png`,fullPage:true});if(width<800){await page.getByRole('button',{name:'Buka navigasi'}).click();await expect(page.getByRole('link',{name:'Profil & akun'})).toBeVisible();await page.keyboard.press('Escape');}}
 await page.goto('/mentor/notifikasi');await expect(page.getByText('Belum dikonfigurasi',{exact:true}).first()).toBeVisible();await expect(page.getByRole('button',{name:'Kirim satu pesan uji'})).toBeDisabled();await fits(page);
 await page.goto('/profil');await fits(page);await page.getByLabel('Nama lengkap').fill('Mentor Pengujian');await page.getByRole('button',{name:'Simpan profil'}).click();await expect(page.getByRole('status').first()).toBeVisible();expect(errors).toEqual([]);
});
test('create participant, attendance, log review, leave approval and deletion',async({browser})=>{
 const context=await browser.newContext();const page=await context.newPage();await login(page);await page.goto('/mentor/monitoring');await page.getByText('Daftarkan peserta baru',{exact:true}).click();
 await page.getByLabel('Nama lengkap').fill('Peserta Alur Browser');await page.getByLabel('Email peserta').fill('browser@example.test');await page.getByLabel('Kata sandi awal').fill(auth.password);await page.getByLabel('Nomor WhatsApp').fill('081234567890');await page.getByRole('button',{name:'Daftarkan peserta',exact:true}).click();await expect(page.getByRole('status').first()).toBeVisible();
 await page.getByLabel('Cari peserta').fill('browser@example.test');await page.getByRole('button',{name:'Tampilkan',exact:true}).click();await page.getByRole('link',{name:'Detail Peserta Alur Browser'}).click();const detail=page.url();
 const studentContext=await browser.newContext({viewport:{width:390,height:844}});const student=await studentContext.newPage();await login(student,'browser@example.test');await expect(student.getByRole('heading',{name:/Halo,/})).toBeVisible();await fits(student);await student.goto('/peserta/absensi');await capture(student,'Clock-In');await capture(student,'Clock-Out');await expect(student.locator('img.photo-thumb').first()).toBeVisible();
 await student.goto('/peserta/laporan-harian');await student.getByLabel('Kegiatan hari ini').fill('Menguji alur aplikasi absensi dari browser secara menyeluruh.');await student.getByRole('button',{name:'Simpan laporan'}).click();await expect(student.getByRole('status').first()).toBeVisible();await fits(student);
 await page.goto(detail);await page.getByRole('button',{name:'Setujui laporan'}).click();await student.reload();await expect(student.getByText('Laporan hari ini sudah disetujui mentor dan tidak dapat diubah.')).toBeVisible();
 await student.goto('/peserta/absensi');const tomorrow=new Date(Date.now()+86400000).toLocaleDateString('en-CA',{timeZone:'Asia/Jakarta'});await student.getByLabel('Tanggal izin').fill(tomorrow);await student.getByLabel('Keterangan',{exact:true}).fill('Pengajuan untuk pengujian lokal browser.');await student.getByRole('button',{name:'Kirim pengajuan'}).click();await expect(student.getByRole('status').first()).toBeVisible();
 await page.goto(detail.split('?')[0]+'?tanggal='+tomorrow);await page.getByRole('button',{name:'Setujui izin'}).click();await expect(page.getByText('Disetujui',{exact:true}).first()).toBeVisible();
 await page.getByLabel('Nama lengkap').fill('Peserta Browser Diperbarui');await page.getByRole('button',{name:'Simpan data peserta'}).click();await expect(page.getByRole('heading',{name:'Peserta Browser Diperbarui'})).toBeVisible();
 page.once('dialog',d=>d.accept());await page.getByRole('button',{name:'Hapus peserta',exact:true}).click();await expect(page).toHaveURL(/monitoring/);await expect(page.getByRole('status').first()).toBeVisible();await studentContext.close();await context.close();
});

test('tasks and learning materials from assignment to approval',async({browser})=>{
 const mentorContext=await browser.newContext();const mentor=await mentorContext.newPage();await login(mentor);
 await mentor.goto('/mentor/monitoring');await mentor.getByText('Daftarkan peserta baru',{exact:true}).click();
 await mentor.getByLabel('Nama lengkap').fill('Peserta Tugas Browser');await mentor.getByLabel('Email peserta').fill('tugas@example.test');await mentor.getByLabel('Kata sandi awal').fill(auth.password);await mentor.getByLabel('Nomor WhatsApp').fill('081234567891');await mentor.getByRole('button',{name:'Daftarkan peserta',exact:true}).click();await expect(mentor.getByRole('status').first()).toBeVisible();
 await mentor.goto('/mentor/tugas/buat');await mentor.getByLabel('Judul').fill('Tugas dari browser');await mentor.getByLabel('Deskripsi').fill('Kerjakan tugas pengujian.');await mentor.getByLabel('Peserta Tugas Browser').check();await mentor.getByRole('button',{name:'Buat tugas'}).click();await expect(mentor.getByRole('status').first()).toBeVisible();
 await mentor.goto('/mentor/materi/buat');await mentor.getByLabel('Judul').fill('Panduan teks browser');await mentor.getByLabel('Jenis materi').selectOption('text');await mentor.getByLabel('Konten').fill('Langkah pertama pengujian.');await mentor.getByLabel('Terbitkan sekarang').check();await mentor.getByRole('button',{name:'Simpan materi'}).click();await expect(mentor.getByRole('status').first()).toBeVisible();
 await mentor.goto('/mentor/materi/buat');await mentor.getByLabel('Judul').fill('Tautan browser');await mentor.getByLabel('Tautan',{exact:false}).first().fill('https://example.com/belajar');await mentor.getByRole('button',{name:'Simpan materi'}).click();await expect(mentor.getByText('Draf',{exact:true}).first()).toBeVisible();
 const studentContext=await browser.newContext({viewport:{width:390,height:844}});const student=await studentContext.newPage();await login(student,'tugas@example.test');await fits(student);
 await expect(student.getByText('Tugas dari browser')).toBeVisible();
 await student.goto('/peserta/materi');await expect(student.getByText('Panduan teks browser')).toBeVisible();await expect(student.getByText('Tautan browser')).toHaveCount(0);await fits(student);
 await student.getByRole('link',{name:'Panduan teks browser'}).click();await expect(student.getByText('Langkah pertama pengujian.')).toBeVisible();
 await student.goto('/peserta/tugas');await fits(student);await student.getByRole('link',{name:'Tugas dari browser'}).first().click();
 await student.getByRole('button',{name:'Tandai sedang dikerjakan'}).click();await expect(student.getByText('Dikerjakan').first()).toBeVisible();
 await student.getByLabel('Catatan pengumpulan').fill('Hasil pertama.');await student.locator('#attachment').setInputFiles({name:'hasil.txt',mimeType:'text/plain',buffer:Buffer.from('isi hasil')});await student.getByRole('button',{name:'Kumpulkan tugas'}).click();await expect(student.getByText('menunggu penilaian mentor').first()).toBeVisible();await fits(student);
 await mentor.goto('/mentor/tugas');await mentor.getByRole('link',{name:'Tugas dari browser',exact:true}).click();await expect(mentor.getByText('Hasil pertama.')).toBeVisible();
 const download=mentor.waitForEvent('download');await mentor.getByRole('link',{name:'Unduh lampiran'}).click();expect((await download).suggestedFilename()).toBeTruthy();
 await mentor.getByLabel('Catatan untuk peserta').fill('Tambahkan detail.');await mentor.getByRole('button',{name:'Minta revisi'}).click();await expect(mentor.getByRole('status').first()).toBeVisible();
 await student.reload();await expect(student.getByText('Tambahkan detail.')).toBeVisible();await student.getByLabel('Catatan pengumpulan').fill('Hasil sudah diperbaiki.');await student.getByRole('button',{name:'Kumpulkan ulang'}).click();await expect(student.getByText('menunggu penilaian mentor').first()).toBeVisible();
 await mentor.reload();await mentor.getByRole('button',{name:'Setujui tugas'}).click();await expect(mentor.getByRole('status').first()).toBeVisible();
 await student.reload();await expect(student.getByText('sudah disetujui mentor')).toBeVisible();await expect(student.getByRole('button',{name:'Kumpulkan ulang'})).toHaveCount(0);
 await mentor.goto('/mentor/materi');await mentor.getByRole('button',{name:'Terbitkan'}).click();await expect(mentor.getByRole('status').first()).toBeVisible();await student.goto('/peserta/materi');await expect(student.getByText('Tautan browser')).toBeVisible();
 await mentor.goto('/mentor/monitoring');await mentor.getByLabel('Cari peserta').fill('tugas@example.test');await mentor.getByRole('button',{name:'Tampilkan',exact:true}).click();await mentor.getByRole('link',{name:'Detail Peserta Tugas Browser'}).click();
 mentor.once('dialog',d=>d.accept());await mentor.getByRole('button',{name:'Hapus peserta',exact:true}).click();await expect(mentor.getByRole('status').first()).toBeVisible();
 await mentor.goto('/mentor/materi');for(const title of ['Panduan teks browser','Tautan browser']){mentor.once('dialog',d=>d.accept());await mentor.getByRole('row',{name:new RegExp(title)}).getByRole('button',{name:/^Hapus/}).click();await expect(mentor.getByRole('status').first()).toBeVisible();}
 await studentContext.close();await mentorContext.close();
});
test('public information pages and progress tracking',async({browser})=>{
 const guestContext=await browser.newContext({viewport:{width:1280,height:900}});const guest=await guestContext.newPage();const errors=[];guest.on('pageerror',e=>errors.push(e.message));
 await guest.goto('/login');await expect(guest.getByPlaceholder('Masukkan kata sandi')).toBeVisible();await expect(guest.locator('meta[name=description]')).toHaveAttribute('content',/Absensi PKL/);
 await guest.getByRole('link',{name:'Panduan penggunaan'}).click();await expect(guest.getByRole('heading',{name:'Panduan penggunaan',level:1})).toBeVisible();await fits(guest);
 await guest.getByRole('link',{name:'Kebijakan privasi'}).first().click();await expect(guest.getByRole('heading',{name:'Kebijakan privasi',level:1})).toBeVisible();await expect(guest.getByRole('heading',{name:'Foto kehadiran'})).toBeVisible();
 await guest.setViewportSize({width:390,height:844});await fits(guest);await guest.getByRole('link',{name:'Masuk',exact:true}).click();await expect(guest).toHaveURL(/login/);expect(errors).toEqual([]);
 const mentorContext=await browser.newContext({viewport:{width:1280,height:900}});const mentor=await mentorContext.newPage();await login(mentor);
 await mentor.getByRole('link',{name:'Progres',exact:true}).first().click();await expect(mentor.getByRole('heading',{name:'Progres peserta'})).toBeVisible();await expect(mentor.locator('tbody tr')).toHaveCount(15);
 await mentor.getByLabel('Cari peserta').fill('pengujian 18');await mentor.getByRole('button',{name:'Terapkan'}).click();await expect(mentor.locator('tbody tr')).toHaveCount(1);
 await mentor.getByRole('link',{name:'Peserta Pengujian 18',exact:true}).click();await expect(mentor.getByRole('heading',{name:'Peserta Pengujian 18'})).toBeVisible();await expect(mentor.getByText('Rincian per minggu')).toBeVisible();await fits(mentor);
 const studentContext=await browser.newContext({viewport:{width:390,height:844}});const student=await studentContext.newPage();await login(student,'pengujian1@example.test');
 await student.goto('/peserta/dashboard');await expect(student.getByRole('heading',{name:'Progres PKL'})).toBeVisible();await student.getByRole('link',{name:'Lihat progres'}).click();await expect(student.getByRole('heading',{name:'Progres saya'})).toBeVisible();await fits(student);
 const forbidden=await student.goto('/mentor/progres');expect(forbidden.status()).toBe(403);
 await guestContext.close();await mentorContext.close();await studentContext.close();
});
