// src/services/supabase.js
import { createClient } from '@supabase/supabase-js';

const supabaseUrl = 'https://kqxwjknyelskqdisxakx.supabase.co';
const supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImtxeHdqa255ZWxza3FkaXN4YWt4Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NTA5NDQ4MTgsImV4cCI6MjA2NjUyMDgxOH0.BrLqwdIaTCw0lpg2ROYst_22sGVR_7wuiwPrZ9cj8zQ';

export const supabase = createClient(supabaseUrl, supabaseKey);