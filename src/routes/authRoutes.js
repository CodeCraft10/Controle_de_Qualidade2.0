const router = require('express').Router();
const asyncHandler = require('../utils/asyncHandler');
const controller = require('../controllers/authController');
const { autenticar } = require('../middlewares/auth');

router.post('/login', asyncHandler(controller.login));
router.get('/perfil', autenticar, controller.perfil);

module.exports = router;
