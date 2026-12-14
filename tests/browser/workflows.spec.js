import {test,expect} from '@playwright/test';
import fs from 'node:fs';
const auth=JSON.parse(fs.readFileSync('.vercel/e2e-auth.json','utf8'));
async function login(page,email=auth.email){await page.goto('/login');await page.getByLabel('Alamat email').fill(email);await page.getByLabel('Kata sandi',{exact:true}).fill(auth.password);await page.getByRole('button',{name:'Masuk',exact:true}).click();await expect(page.locator('h1')).toBeVisible();}
async function capture(page,label){await page.getByRole('button',{name:label,exact:true}).click();await page.getByRole('button',{name:'Ambil foto'}).click();await page.getByRole('button',{name:'Kirim '+label}).click();await expect(page.getByRole('button',{name:label,exact:true})).toBeDisabled();}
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

