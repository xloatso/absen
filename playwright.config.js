import {defineConfig} from '@playwright/test';
export default defineConfig({testDir:'tests/browser',workers:1,timeout:60000,use:{baseURL:'http://127.0.0.1:8010',headless:true,screenshot:'only-on-failure',permissions:['camera'],launchOptions:{args:['--use-fake-ui-for-media-stream','--use-fake-device-for-media-stream']}},reporter:'list'});
