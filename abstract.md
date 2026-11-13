# Abstract - AnatoLab Interactive 3D Anatomy Learning Platform

## Project Overview

AnatoLab is an innovative interactive 3D anatomy learning platform designed specifically for secondary-school biology students (ages 13-18). The platform transforms traditional anatomy education by combining immersive 3D exploration, AI-powered tutoring, spatial assessment, and personalized learning pathways into a cohesive educational experience.

## Vision and Educational Philosophy

The platform follows an "Explore → Understand → Apply → Test → Improve" learning loop, moving beyond passive memorization to active spatial learning. Students learn by interacting with 3D anatomical models, receiving contextual explanations, testing their spatial understanding through challenges, and receiving personalized guidance from an AI tutor grounded in trusted educational knowledge.

## Technology Stack

### Backend (Laravel 11)
- **PHP 8.3** with strict typing (`declare(strict_types=1)`)
- **Laravel 11** framework with modern architecture patterns
- **MySQL 8.0** as the primary database
- **Redis** for caching, sessions, and queue management
- **Laravel Horizon** for queue processing
- **Inertia.js 2** for server-side rendering with Vue.js frontend

### Frontend (Vue 3 + Three.js)
- **Vue 3** with Composition API and `<script setup>` syntax
- **Three.js 0.185** for 3D rendering and interaction
- **GSAP 3.15** for animations
- **Tailwind CSS 4** for styling
- **Vite 5** for build tooling and development
- **TypeScript** for type safety

### AI and Data
- **Anthropic Claude** (default) or **OpenAI** (alternative) for AI tutoring
- **Retrieval-Augmented Generation (RAG)** with vector search
- **MySQL vector store** (default) or **Pinecone** (alternative) for embeddings
- **Abstract AI provider interfaces** for flexibility

## Core Architecture Principles

The application follows a clean architecture with strict boundaries:

1. **Service Layer Dominance**: Business logic resides in services, not controllers or models
2. **Strict Dependency Rules**: Services depend on contracts, never on infrastructure concretes
3. **3D Layer Separation**: The viewer is framework-free and isolated from Vue/Inertia
4. **No Answer Keys on Client**: All validation happens server-side
5. **Deterministic Where Possible**: Mastery calculations and simulation logic are pure functions
6. **AI as Explainer, Not Decider**: AI explains results but doesn't produce them

## Key Features

### 1. Interactive 3D Anatomy Viewer
- **Real-time 3D interaction** with rotation, zoom, and pan controls
- **Structure selection** through hotspot markers (single-mesh models)
- **Highlighting and isolation** of anatomical structures
- **Layer visibility** and cross-section viewing
- **Render-on-demand performance** optimization
- **WebGL fallback** with accessible alternatives

### 2. AI Anatomy Tutor
- **Context-aware tutoring** based on selected structures and current lesson
- **Retrieval-Augmented Generation** for grounded educational answers
- **Safety validation** to prevent clinical diagnosis claims
- **Source attribution** for all educational content
- **Follow-up question generation** for deeper learning

### 3. Learning Modules
- **Organ-based learning** organized by body systems
- **Guided exploration** with structured learning objectives
- **Contextual explanations** integrated with 3D models
- **Progress tracking** through lesson completion

### 4. Assessment System
- **3D Spatial Quizzes**: Students identify structures by clicking on them
- **Multiple Choice Questions** with traditional format
- **Mission-based Learning**: Pathway validation (e.g., "Trace the Blood")
- **Immediate feedback** with correct answer highlighting
- **Mastery scoring** with recency and accuracy factors

### 5. Progress and Personalization
- **Mastery calculation** per body system, organ, and structure
- **Learning analytics** with accuracy trends and misconception tracking
- **Personalized recommendations** for next activities
- **Gamification** through XP, levels, and achievements
- **Dashboard** showing overall progress and weak areas

### 6. Simulations
- **Deterministic state engines** for educational scenarios
- **Visual directives** applied to the 3D model
- **AI explanations** of simulation outcomes
- **"What happens if..." scenarios** (e.g., valve malfunction)

## Current Implementation Status

### Completed Components
- **Platform Foundation**: Laravel skeleton, authentication, routing system
- **3D Viewer Library**: Fully implemented Three.js viewer with hotspot system
- **Anatomy Domain**: Organ/structure API with caching
- **Explore Experience**: Basic organ exploration interface
- **Asset Pipeline**: Model processing and optimization

### In Progress Components
- **Assessment Engine**: Quiz and mission validation system
- **AI Tutor Core**: Context-aware tutoring with safety validation
- **Progress Tracking**: Mastery calculation and recommendations
- **Admin Interface**: Content management tools

### Planned Components
- **RAG System**: Knowledge base and retrieval service
- **Simulations**: Educational scenario engine
- **Content Management**: Full admin CRUD operations
- **Demo Polish**: Performance optimization and accessibility

## Data Model

The application uses a comprehensive MySQL schema with key entities:

### Core Anatomy Data
- **Body Systems**: Cardiovascular, Nervous, Respiratory, etc.
- **Organs**: Heart, Brain, Lungs, etc. with model paths and metadata
- **Anatomical Structures**: Individual parts with anchor positions in normalized space
- **Structure Relations**: Relationships between structures (e.g., "part of")

### Learning Content
- **Lessons**: Structured learning objectives and content
- **Questions**: MCQ, spatial, and short-answer formats
- **Missions**: Sequence-based challenges with validation
- **Simulations**: Educational scenarios with state management

### Progress and AI
- **Learning Mastery**: Scores calculated from attempts and recency
- **Learning Events**: Analytics tracking user interactions
- **Conversations**: AI tutoring history with context
- **Knowledge Base**: Documents and chunks for RAG

## Development Approach

The project follows a structured 14-feature development plan across 7 waves:

1. **Platform Foundation & Shared Contracts**
2. **Anatomy Asset Pipeline & Licence Register**
3. **Anatomy Domain & API** + **Viewer Core Library**
4. **Explore Experience** + **Lessons** + **Assessment Engine** + **AI Tutor Core**
5. **Missions** + **Progress & Mastery** + **RAG & Knowledge Base**
6. **Simulations** + **Admin & Content Management**
7. **Demo Journey & Competition Polish**

## Key Technical Challenges and Solutions

### 1. Single-Mesh Model Limitations
The inherited 3D models are single-mesh (no per-structure geometry), requiring:
- **Hotspot-based selection** using screen-space picking
- **Camera-focused isolation** rather than mesh hiding
- **Global clipping planes** for cross-sections
- **Marker-based layering** system

### 2. AI Integration Architecture
- **Abstract provider interfaces** for Anthropic/OpenAI switching
- **RAG with MySQL vector store** for small corpus efficiency
- **Response validation** for educational safety
- **Queued processing** for expensive operations

### 3. Performance Optimization
- **Render-on-demand** loop for idle scenes
- **LRU asset caching** with disposal discipline
- **Model optimization** (< 2MB, < 150k triangles)
- **Eager loading** to prevent N+1 queries

## Quality and Standards

The project maintains high engineering standards:
- **Seven strict invariants** governing architecture and dependencies
- **Comprehensive testing** with Pest (PHP) and Vitest (JavaScript)
- **Automated verification** through `/verify` and `/boundary-audit` commands
- **Performance budgets** for payload sizes and response times
- **Accessibility compliance** with WCAG 2.2 guidelines

## Asset Management and Licensing

The platform uses a tiered approach to anatomy assets:
- **Primary**: Z-Anatomy (CC BY-SA 4.0) - per-structure meshes, TA2 naming
- **Secondary**: BodyParts3D/Anatomography - fills coverage gaps
- **Tertiary**: NIH 3D - specific gaps and skeletal models

Each asset is carefully registered with provenance tracking and licence verification before deployment.

## Educational Impact

AnatoLab aims to demonstrate that interactive 3D spatial learning, combined with AI contextual tutoring and personalized assessment, can significantly improve anatomy education outcomes for secondary school students. The platform focuses on spatial understanding rather than rote memorization, helping students develop a deeper, more intuitive grasp of human anatomy.

The project represents a sophisticated integration of modern web technologies, AI capabilities, and educational pedagogy to create an engaging and effective learning environment that prepares students for advanced biological and medical education.