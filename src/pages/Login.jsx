import React, { useState } from 'react';
import {
  TextField,
  Button,
  Container,
  Typography,
  Box,
  Alert
} from '@mui/material';
import { supabase } from '../services/supabase';

function Login() {
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [userName, setUserName] = useState('');

  const handleLogin = async () => {
    setError('');
    setUserName('');

    const { data, error } = await supabase
      .from('users')
      .select('full_name')
      .eq('phone', phone)
      .eq('password', password) // لاحقًا يمكن استخدام تشفير
      .single();

    if (error || !data) {
      setError('رقم الهاتف أو كلمة المرور غير صحيحة');
    } else {
      setUserName(data.full_name);

    }
  };

  return (
    <Container maxWidth="sm">
      <Box mt={10} p={4} boxShadow={3} borderRadius={2}>
        <Typography variant="h5" mb={2}>
          تسجيل الدخول
        </Typography>

        {error && (
          <Alert severity="error" sx={{ mb: 2 }}>
            {error}
          </Alert>
        )}

        {userName && (
          <Alert severity="success" sx={{ mb: 2 }}>
            مرحبًا بك، {userName} 👋
          </Alert>
        )}

        <TextField
          fullWidth
          label="رقم الهاتف"
          margin="normal"
          value={phone}
          onChange={(e) => setPhone(e.target.value)}
        />

        <TextField
          fullWidth
          label="كلمة المرور"
          type="password"
          margin="normal"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />

        <Button
          variant="contained"
          color="primary"
          fullWidth
          onClick={handleLogin}
          sx={{ mt: 2 }}
        >
          دخول
        </Button>
      </Box>
    </Container>
  );
}

export default Login;