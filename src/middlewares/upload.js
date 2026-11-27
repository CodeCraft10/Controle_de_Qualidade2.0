const multer = require('multer');
const { env } = require('../config/env');

const upload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: env.maxFileSize, files: 1 },
});

module.exports = upload;
